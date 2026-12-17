<?php

namespace App\Filament\Resources\Vouchers\Schemas;

use App\Models\Voucher;
use App\Services\VoucherService;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VoucherForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Thông tin voucher')
                ->description('Thông tin nhận diện chương trình khuyến mãi.')
                ->schema([
                    TextInput::make('code')
                        ->label('Mã voucher')
                        ->required()
                        ->maxLength(50)
                        ->default(fn (): string =>
                            app(VoucherService::class)->generateCode()
                        )
                        ->dehydrateStateUsing(fn (?string $state): string =>
                            app(VoucherService::class)->normalizeCode($state ?? '')
                        )
                        ->rules(['regex:/^[A-Za-z0-9_-]+$/'])
                        ->unique(
                            table: 'vouchers',
                            column: 'code',
                            ignoreRecord: true,
                        )
                        ->disabled(fn (?Voucher $record): bool =>
                            $record?->usages()->exists() ?? false
                        )
                        ->validationMessages([
                            'required' => 'Vui lòng nhập mã voucher.',
                            'max' => 'Mã voucher không được vượt quá 50 ký tự.',
                            'regex' => 'Mã chỉ được chứa chữ cái, chữ số, dấu gạch ngang và gạch dưới.',
                            'unique' => 'Mã voucher này đã tồn tại.',
                        ])
                        ->helperText('Mã tự sinh. Có thể chỉnh sửa trước khi phát sinh lượt sử dụng.'),

                    TextInput::make('name')
                        ->label('Tên chương trình')
                        ->required()
                        ->maxLength(150)
                        ->validationMessages([
                            'required' => 'Vui lòng nhập tên chương trình.',
                            'max' => 'Tên chương trình không được vượt quá 150 ký tự.',
                        ])
                        ->placeholder('Ví dụ: Ưu đãi khách hàng mới'),

                    Textarea::make('description')
                        ->label('Mô tả')
                        ->rows(3)
                        ->maxLength(1000)
                        ->validationMessages([
                            'max' => 'Mô tả không được vượt quá 1000 ký tự.',
                        ])
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Cấu hình giảm giá')
                ->description('Thiết lập cách tính và điều kiện áp dụng.')
                ->schema([
                    Select::make('discount_type')
                        ->label('Loại giảm giá')
                        ->options([
                            'percentage' => 'Giảm theo phần trăm (%)',
                            'fixed' => 'Giảm số tiền cố định (VNĐ)',
                        ])
                        ->required()
                        ->native(false)
                        ->live()
                        ->disabled(fn (?Voucher $record): bool =>
                            $record?->usages()->exists() ?? false
                        )
                        ->validationMessages([
                            'required' => 'Vui lòng chọn loại giảm giá.',
                            'in' => 'Loại giảm giá không hợp lệ.',
                        ]),

                    TextInput::make('discount_value')
                        ->label('Giá trị giảm')
                        ->required()
                        ->numeric()
                        ->minValue(0.01)
                        ->maxValue(fn ($get): ?float =>
                            $get('discount_type') === 'percentage' ? 100 : null
                        )
                        ->suffix(fn ($get): string =>
                            $get('discount_type') === 'percentage' ? '%' : 'VNĐ'
                        )
                        ->disabled(fn (?Voucher $record): bool =>
                            $record?->usages()->exists() ?? false
                        )
                        ->validationMessages([
                            'required' => 'Vui lòng nhập giá trị giảm.',
                            'numeric' => 'Giá trị giảm phải là số.',
                            'min' => 'Giá trị giảm phải lớn hơn 0.',
                            'max' => 'Mức giảm theo phần trăm không được vượt quá 100%.',
                        ])
                        ->helperText('Phần trăm tối đa 100%. Số tiền được tính bằng VNĐ.'),

                    TextInput::make('max_discount')
                        ->label('Mức giảm tối đa')
                        ->numeric()
                        ->minValue(0.01)
                        ->suffix('VNĐ')
                        ->visible(fn ($get): bool =>
                            $get('discount_type') === 'percentage'
                        )
                        ->disabled(fn (?Voucher $record): bool =>
                            $record?->usages()->exists() ?? false
                        )
                        ->validationMessages([
                            'numeric' => 'Mức giảm tối đa phải là số.',
                            'min' => 'Mức giảm tối đa phải lớn hơn 0.',
                        ])
                        ->helperText('Để trống nếu không giới hạn số tiền giảm.'),

                    TextInput::make('min_order_amount')
                        ->label('Giá trị đơn hàng tối thiểu')
                        ->required()
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->suffix('VNĐ')
                        ->disabled(fn (?Voucher $record): bool =>
                            $record?->usages()->exists() ?? false
                        )
                        ->validationMessages([
                            'required' => 'Vui lòng nhập giá trị đơn hàng tối thiểu.',
                            'numeric' => 'Giá trị đơn hàng phải là số.',
                            'min' => 'Giá trị đơn hàng tối thiểu không được âm.',
                        ]),
                ])
                ->columns(2),

            Section::make('Giới hạn sử dụng')
                ->description('Kiểm soát số lượt sử dụng của chương trình.')
                ->schema([
                    TextInput::make('usage_limit')
                        ->label('Tổng lượt sử dụng tối đa')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->rules([
                            fn (?Voucher $record) => function (
                                string $attribute,
                                $value,
                                $fail
                            ) use ($record): void {
                                if (
                                    $value !== null
                                    && $value !== ''
                                    && $record
                                    && (int) $value < (int) $record->used_count
                                ) {
                                    $fail(
                                        'Giới hạn không được nhỏ hơn số lượt đã sử dụng hoặc đang giữ chỗ.'
                                    );
                                }
                            },
                        ])
                        ->validationMessages([
                            'numeric' => 'Tổng lượt sử dụng phải là số.',
                            'integer' => 'Tổng lượt sử dụng phải là số nguyên.',
                            'min' => 'Tổng lượt sử dụng tối thiểu là 1.',
                        ])
                        ->helperText('Để trống nếu không giới hạn tổng lượt.'),

                    TextInput::make('usage_per_user')
                        ->label('Lượt sử dụng tối đa mỗi khách')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->validationMessages([
                            'numeric' => 'Giới hạn mỗi khách phải là số.',
                            'integer' => 'Giới hạn mỗi khách phải là số nguyên.',
                            'min' => 'Giới hạn mỗi khách tối thiểu là 1.',
                        ])
                        ->helperText('Để trống nếu không giới hạn theo khách hàng.'),
                ])
                ->columns(2),

            Section::make('Thời gian và trạng thái')
                ->description('Xác định thời gian chương trình có hiệu lực.')
                ->schema([
                    DateTimePicker::make('starts_at')
                        ->label('Thời gian bắt đầu')
                        ->required()
                        ->seconds(false)
                        ->native(false)
                        ->validationMessages([
                            'required' => 'Vui lòng chọn thời gian bắt đầu.',
                            'date' => 'Thời gian bắt đầu không hợp lệ.',
                        ]),

                    DateTimePicker::make('expires_at')
                        ->label('Thời gian kết thúc')
                        ->required()
                        ->seconds(false)
                        ->native(false)
                        ->after('starts_at')
                        ->validationMessages([
                            'required' => 'Vui lòng chọn thời gian kết thúc.',
                            'date' => 'Thời gian kết thúc không hợp lệ.',
                            'after' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
                        ]),

                    Select::make('status')
                        ->label('Trạng thái')
                        ->options([
                            'active' => 'Đang bật',
                            'inactive' => 'Đã tắt',
                        ])
                        ->required()
                        ->default('active')
                        ->native(false)
                        ->validationMessages([
                            'required' => 'Vui lòng chọn trạng thái.',
                        ]),
                ])
                ->columns(2),
        ]);
    }
}
