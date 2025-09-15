<?php

namespace App\Filament\Resources\MortgageRequests\Schemas;

use App\Models\House;
use App\Models\Interest;
use App\Models\User;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use function Livewire\after;

class MortgageRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Wizard::make([
                    Step::make('Product and Price')
                        ->schema([
                            Grid::make(3)
                                ->schema([
                                    Select::make('house_id')
                                        ->label('House')
                                        ->options(House::query()->pluck('name', 'id'))
                                        ->searchable()
                                        ->preload()
                                        ->required()
                                        ->live()
                                        ->afterStateUpdated(function ($state, callable $set) {
                                            $house = House::find($state);
                                            if ($house) {
                                                $set('house_price', $house->price ?? 0);
                                            }
                                        }),
                                    
                                    Select::make('interest_id')
                                        ->label('Annual Interest in %')
                                        ->options(function (callable $get) {
                                            $houseId = $get('house_id');
                                            if ($houseId) {
                                                return Interest::where('house_id', $houseId)
                                                    ->get()
                                                    ->pluck('interest', 'id');
                                            }
                                            return [];
                                        })
                                        ->searchable()
                                        ->preload()
                                        ->required()
                                        ->live()
                                        ->afterStateUpdated(function ($state, callable $set) {
                                            $interest = Interest::find($state);
                                            if ($interest) {
                                                $set('bank_name', $interest->bank->name ?? '');
                                                $set('interest', $interest->interest);
                                                $set('duration', $interest->duration);
                                            }
                                        }),

                                    TextInput::make('bank_name')
                                        ->label('Bank Name')
                                        ->required()
                                        ->readOnly(),
                                    
                                    TextInput::make('duration')
                                        ->label('Duration in Years')
                                        ->required()
                                        ->readOnly()
                                        ->numeric()
                                        ->suffix('Years'),
                                    
                                    TextInput::make('interest')
                                        ->label('Interest Rate')
                                        ->required()
                                        ->readOnly()
                                        ->numeric()
                                        ->suffix('%'),
                                    
                                    TextInput::make('house_price')
                                        ->label('House Price')
                                        ->required()
                                        ->readOnly()
                                        ->numeric()
                                        ->prefix('IDR'),
                                    
                                    Select::make('dp_percentage')
                                        ->label('Down Payment (%)')
                                        ->options([
                                            5 => '5%',
                                            10 => '10%',
                                            15 => '15%',
                                            20 => '20%',
                                            40 => '40%',
                                            50 => '50%',
                                            60 => '60%',
                                            80 => '80%',
                                        ])
                                        ->required()
                                        ->live()
                                        ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                            $housePrice = $get('house_price') ?? 0;
                                            $dpAmount = ($state / 100) * $housePrice;
                                            $loanAmount = max($housePrice - $dpAmount, 0);

                                            $set('dp_total_amount', round($dpAmount));
                                            $set('loan_total_amount', round($loanAmount));

                                            $durationYears = $get('duration') ?? 0;
                                            $interestRate = $get('interest') ?? 0;

                                            if ($durationYears > 0 && $interestRate > 0 && $loanAmount > 0) {
                                                $totalPayments = $durationYears * 12;
                                                $monthlyInterestRate = ($interestRate / 100) / 12;

                                                $numerator = $loanAmount * $monthlyInterestRate * pow(1 + $monthlyInterestRate, $totalPayments);
                                                $denominator = pow(1 + $monthlyInterestRate, $totalPayments) - 1;
                                                $monthlyPayment = $denominator > 0 ? $numerator / $denominator : 0;

                                                $set('monthly_amount', round($monthlyPayment));

                                                $loanInterestTotalAmount = $monthlyPayment * $totalPayments;
                                                $set('loan_interest_total_amount', round($loanInterestTotalAmount));
                                            } else {
                                                $set('monthly_payment', 0);
                                                $set('loan_interest_total_amount', 0);
                                            }
                                        }),

                                    TextInput::make('dp_total_amount')
                                        ->label('Down Payment Amount')
                                        ->readOnly()
                                        ->numeric()
                                        ->prefix('IDR'),
                                    
                                    TextInput::make('loan_total_amount')
                                        ->label('Loan Amount')
                                        ->required()
                                        ->readOnly()
                                        ->numeric()
                                        ->prefix('IDR'),

                                    TextInput::make('monthly_amount')
                                        ->label('Monthly Payment')
                                        ->required()
                                        ->readOnly()
                                        ->numeric()
                                        ->prefix('IDR'),

                                    TextInput::make('loan_interest_total_amount')
                                        ->label('Total Payment Amount')
                                        ->readOnly()
                                        ->numeric()
                                        ->prefix('IDR'),
                                ]),
                        ]),
                    Step::make('Customer Information')
                        ->schema([
                            Select::make('user_id')
                                ->relationship('customer', 'email')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, callable $set) {
                                    $user = User::find($state);
                                    
                                    $name = $user->name;
                                    $email = $user->email;

                                    $set('name', $name);
                                    $set('email', $email);
                                })
                                ->afterStateHydrated(function (callable $set, $state) {
                                    $userId = $state;
                                    if ($userId) {
                                        $user = User::find($userId);
                                        $name = $user->name;
                                        $email = $user->email;
                                        $set('name', $name);
                                        $set('email', $email);
                                    }
                                }),
                            
                            TextInput::make('name')
                                ->required()
                                ->readOnly()
                                ->maxLength(255),

                            TextInput::make('email')
                                ->required()    
                                ->readOnly()
                                ->maxLength(255),
                        ]),
                    Step::make('Bank Approval')
                        ->schema([
                            FileUpload::make('document')
                                ->disk('public')
                                ->acceptedFileTypes(['application/pdf'])
                                ->required(),

                            Select::make('status')
                                ->label('Approval Status')
                                ->options([
                                    'Waiting for Bank' => 'Waiting for Bank',
                                    'Approved' => 'Approved',
                                    'Rejected' => 'Rejected',
                                ])
                                ->required(),
                        ]),
                ])
                ->columnSpanFull()
                ->columns(1)
                ->skippable()
            ]);
    }
}
