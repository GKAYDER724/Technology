<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Category;
use App\Models\Product;
use App\Support\CloudinaryImage;
use App\Support\Money;
use App\Support\Sku;
use App\Support\SpecParser;
use App\Support\VariantMatrix;
use App\Support\VariantValidator;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ProductForm
{
    private const ATTRIBUTE_SUGGESTIONS = [
        'Màu sắc', 'Kích cỡ', 'Dung lượng', 'RAM', 'Bộ nhớ trong', 'Chất liệu',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 12])
                ->schema([

                    // ================= CỘT TRÁI =================
                    Grid::make(1)
                        ->schema([
                            Section::make('Thông tin chung')
                                ->schema([
                                    TextInput::make('name')
                                        ->label('Tên sản phẩm')
                                        ->placeholder('Ví dụ: iPhone 15 Pro Max')
                                        ->required()
                                        ->maxLength(200)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (?string $state, Set $set, ?Product $record): void {
                                            $set('sku', Sku::forProduct($state, $record?->product_id));
                                        }),

                                    TextInput::make('sku')
                                        ->label('Mã SKU')
                                        ->helperText('Tự tạo từ tên sản phẩm, có thể chỉnh tay. Biến thể sẽ lấy mã này làm tiền tố.')
                                        ->required()
                                        ->maxLength(80)
                                        ->unique(table: 'products', column: 'sku', ignoreRecord: true)
                                        ->validationMessages(['unique' => 'Mã SKU này đã được sản phẩm khác sử dụng.']),

                                    RichEditor::make('description')
                                        ->label('Mô tả sản phẩm')
                                        ->placeholder('Nhập mô tả chi tiết sản phẩm...')
                                        ->toolbarButtons([
                                            'bold', 'italic', 'underline', 'strike',
                                            'bulletList', 'orderedList',
                                            'h2', 'h3', 'blockquote', 'link',
                                            'undo', 'redo',
                                        ]),
                                ]),

                            Section::make('Dữ liệu sản phẩm')
                                ->schema([
                                    Select::make('product_type')
                                        ->label('Loại sản phẩm')
                                        ->options([
                                            'simple' => 'Sản phẩm đơn giản',
                                            'variable' => 'Sản phẩm có biến thể',
                                        ])
                                        ->default('simple')
                                        ->native(false)
                                        ->live()
                                        ->helperText(fn (string $operation): ?string => $operation === 'edit'
                                            ? 'Không thể đổi loại sản phẩm sau khi đã tạo.'
                                            : 'Chọn "Có biến thể" nếu sản phẩm có nhiều màu, dung lượng, kích cỡ...')
                                        ->disabled(fn (string $operation): bool => $operation === 'edit')
                                        ->afterStateHydrated(function (Select $component, ?Product $record): void {
                                            $component->state(
                                                $record?->variants()->exists() ? 'variable' : 'simple'
                                            );
                                        }),

                                    Tabs::make('product_data')
                                        ->tabs([
                                            self::priceTab(),
                                            self::attributesTab(),
                                        ]),
                                ]),
                        ])
                        ->columnSpan(['lg' => 8]),

                    // ================= CỘT PHẢI =================
                    Grid::make(1)
                        ->schema([
                            Section::make('Đăng bán')
                                ->schema([
                                    Select::make('status')
                                        ->label('Trạng thái')
                                        ->options([
                                            'active' => 'Đang kinh doanh',
                                            'inactive' => 'Ngừng kinh doanh',
                                            'hidden' => 'Đang ẩn',
                                        ])
                                        ->default('active')
                                        ->required()
                                        ->native(false),
                                ]),

                            Section::make('Kiểm tra trước khi bán')
                                ->description('Cập nhật theo những gì bạn đang nhập trên form.')
                                ->schema([
                                    Placeholder::make('publish_checklist')
                                        ->hiddenLabel()
                                        ->content(fn ($livewire): HtmlString => self::checklistHtml((array) ($livewire->data ?? []))),
                                ]),

                            Section::make('Danh mục')
                                ->schema([
                                    Select::make('category_id')
                                        ->label('Danh mục')
                                        ->options(
                                            fn () => Category::query()
                                                ->orderBy('name')
                                                ->pluck('name', 'category_id')
                                                ->toArray()
                                        )
                                        ->searchable()
                                        ->preload()
                                        ->required()
                                        ->native(false)
                                        ->live()
                                        ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                            // Bảng thông số còn trống thì tự điền sẵn các dòng theo danh mục.
                                            if (! $state || ! empty($get('specifications'))) {
                                                return;
                                            }

                                            $category = Category::query()->where('category_id', $state)->first();
                                            $preset = SpecParser::guessPreset($category?->name);

                                            if (! $preset && $category?->parent_id) {
                                                $parent = Category::query()->where('category_id', $category->parent_id)->first();
                                                $preset = SpecParser::guessPreset($parent?->name);
                                            }

                                            if ($preset) {
                                                $set('specifications', array_fill_keys(SpecParser::preset($preset), ''));
                                            }
                                        }),
                                ]),

                            Section::make('Thư viện ảnh')
                                ->description('Ảnh chung của sản phẩm. Chọn đúng 1 ảnh đại diện (không chọn thì hệ thống lấy ảnh đầu tiên).')
                                ->schema([
                                    Repeater::make('images')
                                        ->label('Hình ảnh')
                                        ->relationship('images')
                                        ->defaultItems(0)
                                        ->schema([
                                            self::imageUpload('image', 'Hình ảnh', 'products/gallery', true),
                                            Checkbox::make('is_primary')
                                                ->label('Đặt làm ảnh đại diện')
                                                ->default(false)
                                                ->live()
                                                ->afterStateUpdated(function ($state, $component, Get $get, Set $set): void {
                                                    if ($state) {
                                                        self::turnOffOthers($component, $get, $set, 'images', 'is_primary');
                                                    }
                                                }),
                                        ])
                                        ->addActionLabel('Thêm hình ảnh')
                                        ->reorderableWithButtons(),
                                ]),
                        ])
                        ->columnSpan(['lg' => 4]),
                ])
                ->columnSpanFull(),

            // Danh sách biến thể nằm riêng, rộng hết chiều ngang để bảng không bị chật.
            self::variantsSection(),

            ProductSpecsSection::make(),
        ]);
    }

    // ---------------------------------------------------------------
    // TAB 1: GIÁ & KHO (sản phẩm đơn giản)
    // ---------------------------------------------------------------
    private static function priceTab(): Tab
    {
        return Tab::make('Giá & kho')
            ->icon('heroicon-o-banknotes')
            ->visible(fn (Get $get): bool => $get('product_type') !== 'variable')
            ->schema([
                Grid::make(2)->schema([
                    self::moneyInput('base_price', 'Giá gốc')->required(),

                    self::moneyInput('sale_price', 'Giá khuyến mãi', 'base_price')
                        ->helperText('Để trống nếu không giảm giá. Phải nhỏ hơn giá gốc.'),

                    TextInput::make('stock')
                        ->label('Số lượng tồn kho ban đầu')
                        ->helperText('Chỉ Admin được khai báo tồn kho khi tạo sản phẩm.')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->required()
                        ->visible(
                            fn (string $operation): bool => $operation === 'create'
                                && (int) Auth::user()?->role_id === 1
                        )
                        ->dehydrated(
                            fn (string $operation): bool => $operation === 'create'
                                && (int) Auth::user()?->role_id === 1
                        )
                        ->columnSpanFull(),
                ]),
            ]);
    }

    // ---------------------------------------------------------------
    // TAB 2: THUỘC TÍNH
    // ---------------------------------------------------------------
    private static function attributesTab(): Tab
    {
        return Tab::make('Thuộc tính')
            ->icon('heroicon-o-tag')
            ->badge(fn (Get $get): ?int => count($get('attribute_config') ?? []) ?: null)
            ->visible(fn (Get $get): bool => $get('product_type') === 'variable')
            ->schema([
                Placeholder::make('legacy_notice')
                    ->hiddenLabel()
                    ->visible(fn ($livewire): bool => VariantValidator::isLegacy((array) ($livewire->data ?? [])))
                    ->content(new HtmlString(
                        '<div style="font-size:13px;padding:10px 12px;border-radius:8px;background:rgba(59,130,246,.12)">'
                        . 'Sản phẩm này có biến thể tạo từ phiên bản cũ nên chưa gắn thuộc tính. Bạn vẫn sửa giá, kho, ảnh bình thường. '
                        . 'Nếu khai báo thuộc tính rồi bấm "Tạo biến thể", các biến thể mới sẽ được thêm bên cạnh biến thể cũ '
                        . '(biến thể cũ không bị đổi hay xóa).</div>'
                    )),

                Repeater::make('attribute_config')
                    ->label('Các thuộc tính')
                    ->helperText('Khai báo thuộc tính (ví dụ Màu sắc: Đen, Trắng), rồi xuống mục "Biến thể" bên dưới bấm "Tạo biến thể từ thuộc tính". Ảnh, giá và tồn kho nhập riêng cho từng biến thể.')
                    ->defaultItems(0)
                    ->maxItems(3)
                    ->collapsible()
                    ->itemLabel(function (array $state): string {
                        $name = trim((string) ($state['name'] ?? ''));
                        $values = VariantMatrix::cleanValues($state['values'] ?? []);

                        if ($name === '') {
                            return 'Thuộc tính mới';
                        }

                        if ($values === []) {
                            return $name;
                        }

                        return $name . ': ' . implode(', ', array_slice($values, 0, 4)) . (count($values) > 4 ? '…' : '');
                    })
                    ->addActionLabel('Thêm thuộc tính')
                    ->reorderableWithButtons()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 3])->schema([
                            TextInput::make('name')
                                ->label('Tên thuộc tính')
                                ->placeholder('Ví dụ: Màu sắc')
                                ->datalist(self::ATTRIBUTE_SUGGESTIONS)
                                ->required()
                                ->maxLength(50),

                            TagsInput::make('values')
                                ->label('Giá trị')
                                ->placeholder('Gõ giá trị rồi Enter')
                                ->helperText('Ví dụ: Đen, Trắng, Xanh. Giá trị trùng sẽ tự bị loại.')
                                ->required()
                                ->columnSpan(['md' => 2]),
                        ]),

                        Toggle::make('use_for_variants')
                            ->label('Dùng để tạo biến thể')
                            ->helperText('Tắt nếu chỉ là thông tin hiển thị (ví dụ: Chất liệu).')
                            ->default(true),

                        // Các tùy chọn cũ (kiểu hiển thị, giá trị chọn sẵn, ảnh/mã màu theo giá trị) đã bỏ khỏi giao diện.
                        // Giữ lại dữ liệu của sản phẩm cũ để không bị mất khi sửa sản phẩm.
                        Hidden::make('display_type'),
                        Hidden::make('default_value'),
                        Hidden::make('split_images'),
                        Hidden::make('value_colors'),
                        Hidden::make('value_images'),
                    ]),
            ]);
    }

    // ---------------------------------------------------------------
    // TAB 3: BIẾN THỂ
    // ---------------------------------------------------------------
    private static function variantsSection(): Section
    {
        return Section::make()
            ->icon('heroicon-o-squares-2x2')
            ->columnSpanFull()
            ->visible(fn (Get $get): bool => $get('product_type') === 'variable')
            ->heading(function (Get $get): string {
                $s = VariantMatrix::summary($get('variants') ?? []);

                if ($s['total'] === 0) {
                    return 'Biến thể: chưa có biến thể nào';
                }

                $range = $s['min'] === null
                    ? 'chưa nhập giá'
                    : ($s['min'] === $s['max']
                        ? Money::vnd($s['min'])
                        : Money::vnd($s['min']) . ' – ' . Money::vnd($s['max']));

                return "Biến thể: {$s['total']} biến thể • {$s['active']} đang bán • Giá: {$range} • Tồn kho: {$s['stock']}";
            })
            ->schema([
                Actions::make([
                    self::generateAction(),
                    self::bulkEditAction(),
                ]),

                self::variantsRepeater(),

                Placeholder::make('variants_table_style')
                    ->hiddenLabel()
                    ->content(new HtmlString(
                        '<style>'
                        // Ô ảnh: chỉ hiện ảnh nhỏ, bỏ tên file và dòng "Upload complete".
                        . '.variants-table .filepond--file-info,.variants-table .filepond--file-status{display:none!important}'
                        . '.variants-table .filepond--root{margin-bottom:0}'
                        . '.variants-table .filepond--drop-label{min-height:0!important}'
                        . '.variants-table .filepond--drop-label label{font-size:11px;line-height:1.25;padding:.6em!important}'
                        // Chữ trong ô luôn canh trái, thẳng với tiêu đề cột.
                        . '.variants-table td input{text-align:left}'
                        . '</style>'
                    )),
            ]);
    }

    private static function generateAction(): Action
    {
        return Action::make('generateVariants')
            ->label('Tạo biến thể từ thuộc tính')
            ->icon('heroicon-o-sparkles')
            ->modalHeading('Xem trước các biến thể sẽ tạo')
            ->modalWidth('3xl')
            ->modalSubmitActionLabel('Xác nhận tạo')
            ->schema([
                Placeholder::make('variant_preview')
                    ->hiddenLabel()
                    ->content(fn ($livewire): HtmlString => self::generatePreview($livewire)),
            ])
            ->action(function (Get $get, Set $set, $livewire): void {
                $sku = (string) $get('sku');

                if ($sku === '') {
                    Notification::make()->warning()
                        ->title('Hãy nhập tên sản phẩm trước để tạo SKU.')
                        ->send();

                    return;
                }

                $config = $get('attribute_config') ?? [];
                $count = count(VariantMatrix::combinations($config));

                if ($count === 0) {
                    Notification::make()->warning()
                        ->title('Chưa có thuộc tính nào có giá trị và được bật "Dùng để tạo biến thể".')
                        ->send();

                    return;
                }

                if ($count > VariantMatrix::MAX_COMBINATIONS) {
                    Notification::make()->danger()
                        ->title("Tạo ra {$count} tổ hợp, vượt giới hạn " . VariantMatrix::MAX_COMBINATIONS . '. Hãy bớt giá trị thuộc tính.')
                        ->send();

                    return;
                }

                $isCreate = $livewire instanceof CreateRecord;

                [$variants, $added, $stale] = VariantMatrix::build(
                    $config,
                    $get('variants') ?? [],
                    $sku,
                    removeStale: $isCreate
                );

                $set('variants', $variants);

                $message = $added > 0
                    ? "Đã thêm {$added} biến thể mới. Nhớ nhập giá cho từng biến thể."
                    : 'Không có biến thể mới, các tổ hợp đã tồn tại.';

                if ($stale > 0) {
                    $message .= $isCreate
                        ? " Đã xóa {$stale} biến thể không còn thuộc tính."
                        : " {$stale} biến thể không còn thuộc tính đã được chuyển sang Ngừng kinh doanh.";
                }

                Notification::make()->success()->title($message)->send();
            });
    }

    private static function bulkEditAction(): Action
    {
        return Action::make('bulkEdit')
            ->label('Thao tác hàng loạt')
            ->icon('heroicon-o-adjustments-horizontal')
            ->color('gray')
            ->modalHeading('Thao tác hàng loạt trên biến thể')
            ->modalSubmitActionLabel('Áp dụng')
            ->schema([
                Select::make('field')
                    ->label('Hành động')
                    ->options([
                        'price' => 'Đặt giá gốc',
                        'sale_price' => 'Đặt giá khuyến mãi',
                        'sale_percent' => 'Giảm giá theo phần trăm',
                        'clear_sale' => 'Xóa giá khuyến mãi',
                        'status_active' => 'Chuyển sang "Đang kinh doanh"',
                        'status_inactive' => 'Chuyển sang "Ngừng kinh doanh"',
                    ])
                    ->required()
                    ->native(false)
                    ->live(),

                self::moneyInput('amount', 'Số tiền')
                    ->required()
                    ->visible(fn (Get $get): bool => in_array($get('field'), ['price', 'sale_price'], true)),

                TextInput::make('percent')
                    ->label('Phần trăm giảm')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(99)
                    ->suffix('%')
                    ->required()
                    ->visible(fn (Get $get): bool => $get('field') === 'sale_percent'),

                Select::make('scope_attribute')
                    ->label('Chỉ áp dụng cho thuộc tính')
                    ->placeholder('Tất cả biến thể')
                    ->options(fn ($livewire): array => collect(VariantMatrix::variantAttributes($livewire->data['attribute_config'] ?? []))
                        ->pluck('name', 'name')->all())
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('scope_value', null)),

                Select::make('scope_value')
                    ->label('Giá trị')
                    ->options(function (Get $get, $livewire): array {
                        $attr = collect(VariantMatrix::variantAttributes($livewire->data['attribute_config'] ?? []))
                            ->firstWhere('name', $get('scope_attribute'));

                        return $attr ? array_combine($attr['values'], $attr['values']) : [];
                    })
                    ->native(false)
                    ->visible(fn (Get $get): bool => filled($get('scope_attribute')))
                    ->required(fn (Get $get): bool => filled($get('scope_attribute'))),
            ])
            ->action(function (array $data, Get $get, Set $set): void {
                $variants = $get('variants') ?? [];

                if ($variants === []) {
                    Notification::make()->warning()->title('Chưa có biến thể nào để thao tác.')->send();

                    return;
                }

                $scopeName = $data['scope_attribute'] ?? null;
                $scopeValue = $data['scope_value'] ?? null;
                $done = 0;
                $skipped = 0;

                foreach ($variants as $key => $variant) {
                    if (filled($scopeName) && (VariantMatrix::valuesOf($variant)[$scopeName] ?? null) !== $scopeValue) {
                        continue;
                    }

                    $price = Money::parse($variant['price'] ?? null);
                    $sale = Money::parse($variant['sale_price'] ?? null);

                    switch ($data['field']) {
                        case 'price':
                            $new = Money::parse($data['amount'] ?? null);
                            $variants[$key]['price'] = Money::format($new);

                            // Giá khuyến mãi cũ không còn hợp lệ thì bỏ.
                            if ($sale !== null && $sale >= $new) {
                                $variants[$key]['sale_price'] = null;
                            }
                            break;

                        case 'sale_price':
                        case 'sale_percent':
                            $new = $data['field'] === 'sale_price'
                                ? Money::parse($data['amount'] ?? null)
                                : (int) round(($price ?? 0) * (100 - (int) $data['percent']) / 100);

                            if ($price === null || $new === null || $new < 1 || $new >= $price) {
                                $skipped++;
                                continue 2;
                            }

                            $variants[$key]['sale_price'] = Money::format($new);
                            break;

                        case 'clear_sale':
                            $variants[$key]['sale_price'] = null;
                            break;

                        case 'status_active':
                            $variants[$key]['status'] = 'active';
                            break;

                        case 'status_inactive':
                            $variants[$key]['status'] = 'inactive';
                            break;
                    }

                    $done++;
                }

                $set('variants', $variants);

                $title = "Đã cập nhật {$done} biến thể.";
                if ($skipped > 0) {
                    $title .= " Bỏ qua {$skipped} biến thể vì giá khuyến mãi không hợp lệ (phải nhỏ hơn giá gốc).";
                }

                Notification::make()->success()->title($title)->send();
            });
    }

    private static function variantsRepeater(): Repeater
    {
        $repeater = Repeater::make('variants')
            ->label('Các biến thể')
            ->relationship('variants')
            // Biến thể đã có đơn/giỏ hàng bị khóa xóa bởi database,
            // nên chỉ cho xóa khi đang tạo mới. Khi sửa: chuyển "Ngừng kinh doanh".
            ->deletable(fn (string $operation): bool => $operation === 'create')
            ->addable(false)
            ->reorderable(false)
            ->itemLabel(function (array $state): string {
                $parts = [$state['variant_name'] ?? 'Biến thể mới'];

                if (filled($state['sku'] ?? null)) {
                    $parts[] = $state['sku'];
                }

                $parts[] = Money::vnd($state['price'] ?? null);

                if (($state['status'] ?? 'active') !== 'active') {
                    $parts[] = '(Ngừng kinh doanh)';
                }

                return implode('  •  ', $parts);
            })
            ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                $isAdmin = (int) Auth::user()?->role_id === 1;
                $data['stock'] = $isAdmin ? (int) ($data['stock'] ?? 0) : 0;

                return $data;
            })
            ->mutateRelationshipDataBeforeSaveUsing(function (array $data): array {
                // Không ghi đè tồn kho của biến thể đã có (đi qua nghiệp vụ kho).
                unset($data['stock']);

                return $data;
            })
            ->schema([
                Hidden::make('attribute_values'),

                TextInput::make('variant_name')
                    ->label('Tên biến thể')
                    ->required()
                    ->maxLength(150),

                TextInput::make('sku')
                    ->label('Mã SKU')
                    ->required()
                    ->maxLength(100)
                    ->unique(ignoreRecord: true)
                    ->validationMessages(['unique' => 'Mã SKU này đã tồn tại.']),

                Select::make('status')
                    ->label('Trạng thái')
                    ->options([
                        'active' => 'Đang bán',
                        'inactive' => 'Ngừng bán',
                    ])
                    ->default('active')
                    ->required()
                    ->native(false)
                    ->live(),

                self::moneyInput('price', 'Giá gốc')->prefix(null)->required()->live(onBlur: true),

                self::moneyInput('sale_price', 'Giá khuyến mãi', 'price')->prefix(null)->live(onBlur: true),

                TextInput::make('stock')
                    ->label('Tồn kho')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->disabled(fn (string $operation): bool => $operation === 'edit'
                        || (int) Auth::user()?->role_id !== 1)
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'
                        && (int) Auth::user()?->role_id === 1),

                // Ảnh gọn một hàng nhỏ (không chiếm cả màn hình). Để trống: dùng ảnh chung của sản phẩm.
                self::imageUpload('image', 'Ảnh riêng (tuỳ chọn)', 'products/variants', false)
                    ->imagePreviewHeight('56')
                    ->imageEditor(false),
            ])
            ->helperText(fn (string $operation): ?string => $operation === 'edit'
                ? 'Tồn kho chỉ nhập lúc tạo; sau đó nhập/xuất kho ở mục Kho hàng. Ảnh riêng để trống thì biến thể dùng ảnh chung của sản phẩm.'
                : 'Ảnh riêng để trống thì biến thể dùng ảnh chung của sản phẩm.');

        // Hiển thị dạng BẢNG: mỗi biến thể là 1 dòng, tạo 10 biến thể vẫn dễ nhìn, dễ nhập.
        $tableColumn = \Filament\Forms\Components\Repeater\TableColumn::class;

        if (class_exists($tableColumn) && method_exists($repeater, 'table')) {
            // Tiêu đề canh trái cho thẳng hàng với dữ liệu trong ô (nếu phiên bản Filament hỗ trợ).
            $col = function (string $label, string $width, bool $required = false) use ($tableColumn) {
                $column = $tableColumn::make($label)->width($width);

                if ($required) {
                    $column->markAsRequired();
                }

                if (method_exists($column, 'alignment') && enum_exists(\Filament\Support\Enums\Alignment::class)) {
                    $column->alignment(\Filament\Support\Enums\Alignment::Start);
                }

                return $column;
            };

            $repeater->table([
                $col('Biến thể', '130px', true),
                $col('Mã SKU', '210px', true),
                $col('Trạng thái', '130px', true),
                $col('Giá gốc (₫)', '130px', true),
                $col('Giá KM (₫)', '130px'),
                $col('Kho', '70px'),
                $col('Ảnh', '150px'),
            ]);

            if (method_exists($repeater, 'compact')) {
                $repeater->compact();
            }

            $repeater->extraAttributes(['class' => 'variants-table', 'style' => 'overflow-x:auto']);

            return $repeater;
        }

        // Phiên bản Filament cũ không có chế độ bảng: dùng danh sách thu gọn.
        return $repeater->collapsible()->columns(3);
    }

    // ---------------------------------------------------------------
    // Helper dùng chung
    // ---------------------------------------------------------------

    /** Ô nhập tiền VNĐ: hiển thị 1.500.000, kiểm tra > 0 và (nếu là giá KM) nhỏ hơn giá gốc. */
    private static function moneyInput(string $name, string $label, ?string $priceField = null): TextInput
    {
        $isSale = $priceField !== null;

        return TextInput::make($name)
            ->label($label)
            ->prefix('₫')
            ->placeholder('0')
            ->inputMode('numeric')
            ->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))
            ->formatStateUsing(fn ($state) => Money::format($state))
            ->dehydrateStateUsing(fn ($state) => Money::parse($state))
            ->rules([
                fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($label, $priceField, $isSale, $get): void {
                    $amount = Money::parse($value);

                    if ($amount === null || $amount < 1) {
                        $fail("{$label} phải lớn hơn 0.");

                        return;
                    }

                    if ($isSale) {
                        $price = Money::parse($get($priceField));

                        if ($price !== null && $amount >= $price) {
                            $fail("{$label} phải nhỏ hơn giá gốc.");
                        }
                    }
                },
            ]);
    }

    // ---------------------------------------------------------------
    // HTML cho phần xem trước và danh sách kiểm tra
    // ---------------------------------------------------------------

    private static function notice(string $text): HtmlString
    {
        return new HtmlString('<div style="font-size:13px;padding:10px 12px;border-radius:8px;background:rgba(245,158,11,.12)">' . e($text) . '</div>');
    }

    private static function badge(string $text, string $rgb): string
    {
        return '<span style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;background:rgba(' . $rgb . ',.15)">' . e($text) . '</span>';
    }

    /** Bảng xem trước trong hộp thoại "Tạo biến thể từ thuộc tính". */
    private static function generatePreview($livewire): HtmlString
    {
        $data = (array) ($livewire->data ?? []);
        $sku = (string) ($data['sku'] ?? '');
        $config = $data['attribute_config'] ?? [];

        if ($sku === '') {
            return self::notice('Hãy nhập tên sản phẩm trước để có mã SKU.');
        }

        $count = count(VariantMatrix::combinations($config));

        if ($count === 0) {
            return self::notice('Chưa có thuộc tính nào có giá trị và được bật "Dùng để tạo biến thể". Hãy khai báo ở tab "Thuộc tính".');
        }

        if ($count > VariantMatrix::MAX_COMBINATIONS) {
            return self::notice("Tạo ra {$count} tổ hợp, vượt giới hạn " . VariantMatrix::MAX_COMBINATIONS . '. Hãy bớt giá trị thuộc tính.');
        }

        $isCreate = $livewire instanceof CreateRecord;
        $p = VariantMatrix::preview($config, (array) ($data['variants'] ?? []), $sku, $isCreate);

        $rows = collect($p['rows'])->map(function (array $row) use ($isCreate): string {
            $badge = match ($row['state']) {
                'new' => self::badge('Sẽ tạo mới', '34,197,94'),
                'exists' => self::badge('Đã có, giữ nguyên', '107,114,128'),
                default => self::badge($isCreate ? 'Lỗi thời, sẽ bị xóa' : 'Lỗi thời, chuyển ngừng bán', '239,68,68'),
            };

            return '<tr style="border-top:1px solid rgba(128,128,128,.25)">'
                . '<td style="padding:6px 10px;font-size:13px">' . e($row['label']) . '</td>'
                . '<td style="padding:6px 10px;font-family:monospace;font-size:12px">' . e($row['sku']) . '</td>'
                . '<td style="padding:6px 10px">' . $badge . '</td></tr>';
        })->implode('');

        $summary = "Tổng {$count} tổ hợp: <b>{$p['added']}</b> sẽ tạo mới, <b>{$p['kept']}</b> đã có"
            . ($p['stale'] > 0 ? ", <b>{$p['stale']}</b> lỗi thời" : '') . '.';

        return new HtmlString(
            '<div style="font-size:13px;margin-bottom:8px">' . $summary . '</div>'
            . '<div style="max-height:320px;overflow:auto;border:1px solid rgba(128,128,128,.25);border-radius:8px">'
            . '<table style="width:100%;border-collapse:collapse">'
            . '<thead><tr style="text-align:left;font-size:11px;opacity:.7">'
            . '<th style="padding:6px 10px">Biến thể</th><th style="padding:6px 10px">SKU</th><th style="padding:6px 10px">Trạng thái</th>'
            . '</tr></thead><tbody>' . $rows . '</tbody></table></div>'
        );
    }

    /** Danh sách kiểm tra "đủ điều kiện bán" ở cột phải. */
    private static function checklistHtml(array $data): HtmlString
    {
        $items = VariantValidator::checklist($data);
        $missing = collect($items)->filter(fn (array $i): bool => $i['required'] && ! $i['ok'])->count();

        $lines = collect($items)->map(function (array $item): string {
            $icon = $item['ok'] ? '✅' : ($item['required'] ? '⚠️' : '➖');
            $opacity = $item['ok'] || $item['required'] ? '1' : '.6';

            return '<div style="font-size:13px;padding:2px 0;opacity:' . $opacity . '">' . $icon . ' ' . e($item['label']) . '</div>';
        })->implode('');

        $head = $missing === 0
            ? '<div style="font-weight:600;font-size:13px;margin-bottom:6px">Sản phẩm đủ điều kiện để bán.</div>'
            : '<div style="font-weight:600;font-size:13px;margin-bottom:6px">Còn thiếu ' . $missing . ' mục bắt buộc.</div>';

        $color = $missing === 0 ? '34,197,94' : '245,158,11';

        return new HtmlString(
            '<div style="padding:10px 12px;border-radius:8px;background:rgba(' . $color . ',.12)">' . $head . $lines . '</div>'
        );
    }

    /** Khi bật cờ ở một dòng của repeater thì tắt cờ đó ở các dòng còn lại (chỉ cho phép 1 dòng). */
    private static function turnOffOthers($component, Get $get, Set $set, string $list, string $flag): void
    {
        $pattern = '/\.' . preg_quote($list, '/') . '\.([^.]+)\.' . preg_quote($flag, '/') . '$/';

        if (! preg_match($pattern, $component->getStatePath(), $m)) {
            return;
        }

        foreach (array_keys((array) ($get('../../' . $list) ?? [])) as $key) {
            if ((string) $key !== $m[1]) {
                $set("../../{$list}.{$key}.{$flag}", false);
            }
        }
    }

    // ---------------------------------------------------------------
    // Upload ảnh lên Cloudinary (dùng chung cho thư viện ảnh và biến thể)
    // ---------------------------------------------------------------
    private static function imageUpload(string $name, string $label, string $folder, bool $required, bool $multiple = false): FileUpload
    {
        $upload = FileUpload::make($name)
            ->label($label)
            ->image()
            ->disk('cloudinary')
            ->fetchFileInformation(false)
            ->required($required)
            ->maxSize(5120)
            ->imageEditor()
            ->saveUploadedFileUsing(function (TemporaryUploadedFile $file) use ($folder): ?string {
                $publicId = $folder . '/' . Str::uuid();

                $uploaded = Storage::disk('cloudinary')->put($publicId, $file->get());

                if (! $uploaded) {
                    throw new \RuntimeException('Không thể tải ảnh lên Cloudinary.');
                }

                return Storage::disk('cloudinary')->url($publicId);
            })
            ->getUploadedFileUsing(function (string $file): array {
                $url = Str::startsWith($file, ['http://', 'https://'])
                    ? $file
                    : Storage::disk('public')->url($file);

                return [
                    'name' => basename(parse_url($file, PHP_URL_PATH) ?: $file),
                    'size' => 0,
                    'type' => null,
                    'url' => $url,
                ];
            })
            ->deleteUploadedFileUsing(function (string $file): void {
                CloudinaryImage::delete($file);
            })
            ->validationMessages([
                'max' => 'Ảnh không được vượt quá 5MB.',
                'image' => 'Tệp tải lên phải là hình ảnh.',
            ]);

        if ($multiple) {
            $upload
                ->multiple()
                ->maxFiles(10)
                ->reorderable()
                ->appendFiles()
                ->panelLayout('grid');
        }

        return $upload;
    }
}
