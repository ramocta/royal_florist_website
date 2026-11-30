<?php

namespace App\Providers;

use App\Services\NotifikasiAdminService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Setiap kali layout admin dirender, kirim variabel $notifikasi ke dalamnya.
        // Jadi lonceng di header terisi di SEMUA halaman admin tanpa mengubah satu per satu controller-nya.
        View::composer('layouts.admin', function ($view) {
            $view->with('notifikasi', app(NotifikasiAdminService::class)->ambil());
        });

        ResetPassword::toMailUsing(function ($notifiable, $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Reset Password Akun Anda')
                ->greeting('Halo, ' . $notifiable->nama . '!')
                ->line('Kami menerima permintaan reset password untuk akun Anda.')
                ->action('Reset Password', $url)
                ->line('Link ini berlaku selama 60 menit.')
                ->line('Jika Anda tidak merasa meminta reset password, abaikan email ini.')
                ->salutation('Salam, Tim ' . config('app.name'));
        });
    }
}
