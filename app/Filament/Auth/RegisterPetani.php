<?php

namespace App\Filament\Auth;

use App\Models\Petani;
use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\RegistrationResponse;
use Filament\Auth\Pages\Register;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;

class RegisterPetani extends Register
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nama lengkap')
                ->required()
                ->maxLength(255)
                ->autofocus(),
            $this->getEmailFormComponent(),
            TextInput::make('no_hp')
                ->label('No. HP')
                ->tel()
                ->maxLength(20),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
        ]);
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('username')
            ->label('NIK (16 digit)')
            ->required()
            ->rule('digits:16')
            ->unique(User::class, 'username')
            ->extraInputAttributes(['inputmode' => 'numeric']);
    }

    protected function handleRegistration(#[SensitiveParameter] array $data): Model
    {
        $petani = Petani::query()->where('nik', $data['username'])->first();
        $sudahDipakai = $petani?->user()->exists() ?? false;

        $user = User::query()->create([
            'name' => $data['name'],
            'username' => $data['username'],
            'password' => $data['password'],
            'petani_id' => $sudahDipakai ? null : $petani?->id,
            'is_active' => false,
        ]);

        $user->assignRole('petani');

        return $user;
    }

    public function register(): ?RegistrationResponse
    {
        $response = parent::register();

        if ($response === null) {
            return null;
        }

        Filament::auth()->logout();
        session()->regenerate();

        Notification::make()
            ->title('Pendaftaran terkirim')
            ->body('Akun aktif setelah admin kios mencocokkan NIK Anda.')
            ->success()
            ->persistent()
            ->send();

        return new class implements RegistrationResponse
        {
            public function toResponse($request)
            {
                return redirect()->to(Filament::getLoginUrl());
            }
        };
    }
}
