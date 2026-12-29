<?php
namespace App\Filament\Resources\FlashSales;
use App\Filament\Resources\FlashSales\Pages;
use App\Models\FlashSale;
use App\Models\Product;
use App\Services\FlashSaleManager;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FlashSaleResource extends Resource {
    protected static ?string $model = FlashSale::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bolt';
    protected static ?string $navigationLabel = 'Flash Sale';
    protected static ?string $modelLabel = 'Jadwal Flash Sale';
    protected static ?string $pluralModelLabel = 'Flash Sale Management';
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?int $navigationSort = 1;

    public static function scheduleFields(): array {
        return [
            TextInput::make('name')->label('Nama jadwal')->required()->maxLength(100)->placeholder('Contoh: Weekend Flash Sale')->columnSpanFull(),
            DateTimePicker::make('starts_at')->label('Mulai (WIB)')->seconds(false)->displayFormat('d M Y, H:i')->native(false),
            DateTimePicker::make('ends_at')->label('Selesai (WIB)')->seconds(false)->displayFormat('d M Y, H:i')->native(false),
            Placeholder::make('clock')->label('Waktu demo')->content(fn()=>FlashSale::clock()->format('d M Y, H:i').' WIB • jadwal harus tidak overlap')->columnSpanFull(),
        ];
    }
    public static function itemFields(): array {
        return [
            Textarea::make('paste_tsv')->label('Paste dari Excel (opsional)')->placeholder("SKU\tDiskon (%)\tKuota\nPROD0001\t20\t10")->rows(3)
                ->helperText('Salin tiga kolom dari Excel: SKU, diskon, kuota. Maksimal enam baris. Setelah paste, klik di luar field.')
                ->live(onBlur: true)->dehydrated(false)->columnSpanFull()->afterStateUpdated(function(?string $state, Set $set) {
                    if (!trim($state ?? '')) return;
                    $rows=[]; $lines=preg_split('/\R/',trim($state));
                    foreach($lines as $line) {
                        $parts=array_map('trim',preg_split('/\t|,|;/',trim($line)));
                        if (strtolower($parts[0]??'')==='sku') continue;
                        if(count($parts)!==3 || !preg_match('/^\d+%?$/',$parts[1]) || !ctype_digit($parts[2])) {
                            Notification::make()->title('Format Excel tidak valid')->body('Gunakan SKU, diskon, kuota.')->danger()->send();return;
                        }
                        $rows[]=['sku'=>$parts[0],'discount'=>(int)$parts[1],'quota'=>(int)$parts[2]];
                    }
                    if(count($rows)>6 || count(array_unique(array_column($rows,'sku')))!==count($rows)) {
                        Notification::make()->title('Maksimal enam SKU unik')->danger()->send();return;
                    }
                    $set('items',$rows);
                    Notification::make()->title('Data Excel dimasukkan')->success()->send();
                }),
            Repeater::make('items')->label('Produk Flash Sale')->maxItems(6)->defaultItems(0)->addActionLabel('Tambah SKU')
                ->itemLabel(fn(array $state): ?string=>$state['sku']??null)->collapsible()->columnSpanFull()->columns(3)
                ->schema([
                    Select::make('sku')->label('SKU produk')->options(fn()=>Product::where('active',true)->orderBy('name')->get()->mapWithKeys(fn($p)=>[$p->sku=>$p->name.' · '.$p->sku])->all())
                        ->searchable()->required()->live()->disableOptionsWhenSelectedInSiblingRepeaterItems()->columnSpanFull(),
                    TextInput::make('discount')->label('Diskon (%)')->numeric()->integer()->minValue(1)->maxValue(99)->required()->live(onBlur:true),
                    TextInput::make('quota')->label('Kuota (unit)')->numeric()->integer()->minValue(1)->required()->live(onBlur:true),
                    Placeholder::make('promo_price_ui')->label('Harga promo')->content(function(Get $get) {
                        $p=Product::where('sku',$get('sku'))->first();
                        return $p ? FlashSaleManager::rupiah(round($p->price*(100-(int)$get('discount'))/100)) : '—';
                    }),
                    Placeholder::make('regular_ui')->label('Harga reguler')->content(fn(Get $get)=>($p=Product::where('sku',$get('sku'))->first())?FlashSaleManager::rupiah($p->price):'—'),
                    Placeholder::make('atp_ui')->label('ATP tersedia')->content(fn(Get $get,?FlashSale $record)=>($p=Product::where('sku',$get('sku'))->first())?FlashSaleManager::atp($p,$record?->id).' unit':'—'),
                    Placeholder::make('min_ui')->label('Harga minimum')->content(fn(Get $get)=>($p=Product::where('sku',$get('sku'))->first())?FlashSaleManager::rupiah($p->min_price):'—'),
                ])->helperText('Publikasi membutuhkan tepat 6 SKU aktif, unik, harga promo tidak di bawah minimum, dan kuota tidak melebihi ATP.'),
        ];
    }
    public static function reviewFields(): array {
        return [
            Placeholder::make('overview')->label('Ringkasan')->content(fn(Get $get)=>count($get('items')??[]).'/6 SKU • '.array_sum(array_column($get('items')??[],'quota')).' unit'),
            Select::make('state')->label('Simpan sebagai')->options(['draft'=>'Draft','published'=>'Publikasikan jadwal'])->default('draft')->required()->helperText('Draft dapat berisi kurang dari enam SKU. Publikasi menjalankan validasi jadwal dan persediaan di server.'),
        ];
    }
    public static function form(Schema $schema): Schema {
        return $schema->components([
            Section::make('Informasi jadwal')->schema(static::scheduleFields())->columns(2)->columnSpanFull(),
            Section::make('Pilih & atur SKU')->schema(static::itemFields())->columnSpanFull(),
            Section::make('Review & publish')->schema(static::reviewFields())->columnSpanFull(),
        ]);
    }
    public static function infolist(Schema $schema): Schema {
        return $schema->components([
            Section::make('Informasi jadwal')->schema([
                TextEntry::make('code')->label('ID jadwal'), TextEntry::make('name')->label('Nama jadwal'),
                TextEntry::make('status')->label('Status')->badge()->formatStateUsing(fn($state)=>FlashSale::labels()[$state]??$state)->color(fn($state)=>FlashSale::colors()[$state]??'gray'),
                TextEntry::make('starts_at')->label('Mulai (WIB)')->dateTime('d M Y, H:i'), TextEntry::make('ends_at')->label('Selesai (WIB)')->dateTime('d M Y, H:i'),
                TextEntry::make('total_quota')->label('Total kuota')->suffix(' unit'), TextEntry::make('owner')->label('Pengelola'),
            ])->columns(3)->columnSpanFull(),
            Section::make('Daftar produk')->schema([
                RepeatableEntry::make('items')->label('Produk')->schema([
                    TextEntry::make('sku')->label('SKU'),TextEntry::make('discount')->label('Diskon')->suffix('%'),
                    TextEntry::make('regular_price')->label('Reguler')->formatStateUsing(fn($state)=>FlashSaleManager::rupiah($state)),
                    TextEntry::make('promo_price')->label('Promo')->formatStateUsing(fn($state)=>FlashSaleManager::rupiah($state)),
                    TextEntry::make('quota')->label('Kuota'),TextEntry::make('sold')->label('Terjual')
                ])->columns(6),
            ])->columnSpanFull(),
            Section::make('Audit log')->schema([
                RepeatableEntry::make('audit')->label('Riwayat')->schema([
                    TextEntry::make('time')->label('Waktu (WIB)'),TextEntry::make('action')->label('Aksi'),TextEntry::make('detail')->label('Keterangan'),
                ])->columns(3),
            ])->columnSpanFull(),
        ]);
    }
    public static function table(Table $table): Table {
        return $table->defaultSort('starts_at')->columns([
            TextColumn::make('name')->label('Nama jadwal')->description(fn(FlashSale $record)=>$record->code)->searchable(query: function(Builder $query, string $search): Builder {
                $like='%'.mb_strtolower($search).'%';
                return $query->where(function(Builder $q) use($like,$search) {
                    $q->whereRaw('LOWER(name) LIKE ?',[$like])->orWhereRaw('LOWER(CAST(items AS TEXT)) LIKE ?',[$like]);
                    if(preg_match('/^FS-0*(\d+)$/i',$search,$match)) $q->orWhere('id',(int)$match[1]);
                });
            })->sortable()->weight('bold'),
            TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn($state)=>FlashSale::labels()[$state]??$state)->color(fn($state)=>FlashSale::colors()[$state]??'gray'),
            TextColumn::make('starts_at')->label('Waktu (WIB)')->dateTime('d M, H:i')->description(fn(FlashSale $record)=>$record->ends_at?'s.d. '.$record->ends_at->format('d M, H:i'):'Belum ditentukan')->sortable(),
            TextColumn::make('sku_count')->label('SKU'), TextColumn::make('total_quota')->label('Kuota')->suffix(' unit'),
            TextColumn::make('owner')->label('Pengelola')->toggleable(),
        ])->filters([
            SelectFilter::make('status')->label('Status')->options(FlashSale::labels())->query(fn(Builder $query,array $data)=>empty($data['value'])?$query:$query->withStatus($data['value'])),
            Filter::make('days')->label('Periode')->schema([
                \Filament\Forms\Components\DatePicker::make('from')->label('Mulai dari'),
                \Filament\Forms\Components\DatePicker::make('to')->label('Sampai'),
            ])->query(fn(Builder $query,array $data)=>$query->when($data['from']??null,fn($q,$d)=>$q->whereDate('starts_at','>=',$d))->when($data['to']??null,fn($q,$d)=>$q->whereDate('starts_at','<=',$d))),
        ])->recordActions([
            ViewAction::make()->label('Detail'),
            EditAction::make()->label('Edit')->visible(fn(FlashSale $record)=>in_array($record->status,['draft','scheduled'])),
            Action::make('duplicate')->label('Duplikasi')->icon('heroicon-o-document-duplicate')->requiresConfirmation()->action(function(FlashSale $record) { 
                $copy=app(FlashSaleManager::class)->duplicate($record);
                Notification::make()->title('Draft salinan dibuat')->success()->send();
                return redirect(static::getUrl('edit',['record'=>$copy]));
            }),
            Action::make('cancel')->label('Batal')->icon('heroicon-o-x-circle')->color('danger')->visible(fn(FlashSale $record)=>in_array($record->status,['draft','scheduled']))
                ->schema([Textarea::make('reason')->label('Alasan pembatalan')->required()->maxLength(500)])->requiresConfirmation()
                ->action(function(FlashSale $record,array $data) {
                    app(FlashSaleManager::class)->cancel($record,$data['reason']);
                    Notification::make()->title('Jadwal dibatalkan')->success()->send();
                }),
        ]);
    }
    public static function getPages(): array {
        return [
            'index'=>Pages\ListFlashSales::route('/'),
            'create'=>Pages\CreateFlashSale::route('/create'),
            'view'=>Pages\ViewFlashSale::route('/{record}'),
            'edit'=>Pages\EditFlashSale::route('/{record}/edit'),
        ];
    }
}
