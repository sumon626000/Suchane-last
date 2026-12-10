<?php

namespace App\Providers;

use App\Models\PortalEntry;
use App\Models\PortalMenuItem;
use App\Models\User;
use App\Support\AccountAccess;
use App\Support\AdmissionCatalogue;
use App\Support\AdmissionWorkflow;
use App\Support\DatabaseFilesystemAdapter;
use App\Support\OperationSignals;
use App\Support\PortalSection;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;
use League\Flysystem\Filesystem;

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
        Storage::extend('database', function ($app, array $config): FilesystemAdapter {
            $adapter = new DatabaseFilesystemAdapter($app['db']->connection($config['connection'] ?? null), $config['name'] ?? 'default');

            return new FilesystemAdapter(new Filesystem($adapter, $config), $adapter, $config);
        });

        if ($this->app->isProduction()) {
            config(['app.debug' => false]);
        }

        Gate::define('manage-portal-content', fn (User $user): bool => app(AccountAccess::class)->permits($user, 'portal.manage'));
        Gate::define('view-office-audit', fn (User $user): bool => app(AccountAccess::class)->permits($user, 'audit.view'));
        Gate::define('review-applications', fn (User $user): bool => app(AdmissionWorkflow::class)->canReview($user));
        Gate::define('manage-payments', fn (User $user): bool => app(AccountAccess::class)->permits($user, 'payments.manage'));
        Gate::define('manage-office-tokens', fn (User $user): bool => app(AccountAccess::class)->hasGlobalRole($user, 'admin'));
        Gate::define('manage-operations', fn (User $user): bool => app(AccountAccess::class)->permits($user, 'operations.manage'));
        Event::listen(ScheduledTaskFailed::class, fn () => app(OperationSignals::class)->record('scheduled_failure'));
        Event::listen(JobFailed::class, fn () => app(OperationSignals::class)->record('job_failure'));
        Gate::define('manage-certificates', fn (User $user): bool => app(AccountAccess::class)->permits($user, 'certificates.manage'));
        Gate::define('manage-communications', fn (User $user): bool => app(AccountAccess::class)->permits($user, 'communications.manage'));

        RateLimiter::for('account-login', function (Request $request): array {
            $raw = $request->input('login');
            $login = is_string($raw) ? strtolower(trim(substr($raw, 0, 200))) : '';

            return [
                Limit::perMinute(25)->by('ip:'.$request->ip()),
                Limit::perMinute(7)->by('login:'.hash('sha256', $login.'|'.$request->ip())),
            ];
        });
        RateLimiter::for('office-challenge', fn (Request $request): Limit => Limit::perMinute(7)->by(
            'office:'.$request->ip().'|'.$request->session()->get('office_pending.user_id', 0),
        ));
        RateLimiter::for('account-recovery', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('account-api', fn (Request $request): Limit => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('ebt-upload', fn (Request $request): Limit => Limit::perMinute(24)->by('ebt:'.$request->user()?->id));
        foreach (['support-messages' => 5, 'certificate-lookup' => 30, 'certificate-files' => 8,
            'attendance-capture' => 30, 'attendance-check-in' => 30, 'attendance-open' => 15] as $key => $maximum) {
            RateLimiter::for($key, fn (Request $request): Limit => Limit::perMinute($maximum)->by($request->user()?->id ?? $request->ip()));
        }

        ResetPassword::toMailUsing(function (User $user, string $token): MailMessage {
            $url = rtrim(config('app.url'), '/').route('password.reset', ['token' => $token, 'email' => $user->email], absolute: false);

            return (new MailMessage)->subject(__('accounts.reset_title'))
                ->line(__('accounts.reset_mail'))->action(__('accounts.reset_title'), $url)
                ->line(__('accounts.reset_mail_expiry'));
        });

        View::composer('layouts.portal', function (BladeView $view): void {
            $menu = PortalMenuItem::query()->whereNull('parent_id')->where('is_visible', true)
                ->with(['children' => fn ($query) => $query->where('is_visible', true)])
                ->orderBy('position')->orderBy('id')->get();
            $branding = PortalEntry::published()->where('kind', PortalSection::Branding->value)
                ->whereIn('slug', ['suchana-logo', 'sfdb-logo', 'apple-touch-icon'])->with('assets')->get()->keyBy('slug');
            $settings = DB::table('portal_settings')->whereIn('key', [
                'hero_title_bn', 'hero_title_en',
                'support_email', 'default_theme', 'accent_color', 'whatsapp_url', 'facebook_url', 'youtube_url', 'instagram_url', 'chat_url',
            ])->pluck('value', 'key')->map(fn ($value) => json_decode($value, true))->all();

            $mastheadImages = collect();
            $mastheadSections = request()->routeIs('home') ? [PortalSection::Banner] : [PortalSection::Banner, PortalSection::Gallery];
            foreach ($mastheadSections as $section) {
                if ($mastheadImages->count() === 5) {
                    break;
                }
                $images = PortalEntry::published()->where('kind', $section->value)->whereHas('assets')
                    ->with('assets')->orderBy('position')->orderBy('id')->limit(5)->get()->flatMap->assets
                    ->filter(fn ($asset): bool => $asset->isImage());
                $mastheadImages = $mastheadImages->concat($images)->unique('storage_key')->take(5);
            }

            $portalAccount = auth('web')->user();
            $view->with(compact('menu', 'branding', 'settings', 'mastheadImages', 'portalAccount'));
        });

        View::composer('portal-admin.layout', function (BladeView $view): void {
            $view->with('portalAppearance', DB::table('portal_settings')->whereIn('key', ['default_theme', 'accent_color'])
                ->pluck('value', 'key')->map(fn ($value) => json_decode($value, true))->all());
            $actor = request()->user();
            $access = app(AccountAccess::class);
            $scope = $actor instanceof User ? app(AdmissionCatalogue::class)->branchScope($actor) : [];
            $canReport = $actor instanceof User
                && ($access->permits($actor, 'reports.read') || $access->branchesWithPermission($actor, 'reports.read') !== []);
            $view->with('catalogueNav', ['global' => $scope === null, 'branch' => $scope !== [], 'reports' => $canReport]);
        });
    }
}
