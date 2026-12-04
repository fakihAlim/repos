<?php

namespace App\Providers;

use App\Models\Certificate;
use App\Models\DocumentFile;
use App\Models\Submission;
use App\Policies\CertificatePolicy;
use App\Policies\DocumentFilePolicy;
use App\Policies\SubmissionPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Submission::class, SubmissionPolicy::class);
        Gate::policy(DocumentFile::class, DocumentFilePolicy::class);
        Gate::policy(Certificate::class, CertificatePolicy::class);

        RateLimiter::for('login', function (Request $request) {
            $identifier = strtolower(trim((string) $request->input('identifier', 'guest')));

            return [
                Limit::perMinute(10)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('id:'.$identifier),
            ];
        });

        RateLimiter::for('search', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('document-stream', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });
    }
}
