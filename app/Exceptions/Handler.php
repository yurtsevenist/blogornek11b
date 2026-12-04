<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use App\Models\UserError;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            $request = request();

            // Expected client errors (404, validation, authorization, etc.) are not application failures.
            if ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500) {
                return;
            }

            if ($e instanceof HttpResponseException && $e->getResponse()->getStatusCode() < 500) {
                return;
            }

            // Admin panel failures are already available in the normal Laravel log.
            if ($request->is('admin') || $request->is('admin/*')) {
                return;
            }

            try {
                $user = $request->user();
                $sourceFile = mb_substr($e->getFile(), 0, 2048);
                $sourceLine = $e->getLine();
                $message = mb_substr($e->getMessage(), 0, 10000);
                $exception = get_class($e);
                $fingerprint = hash('sha256', $exception."\n".$message."\n".$sourceFile.':'.$sourceLine);
                $occurredAt = now();
                $occurrence = [
                    'occurred_at' => $occurredAt->toIso8601String(),
                    'user_id' => $user?->id,
                    'user_name' => $user?->name,
                    'user_email' => $user?->email,
                    'ip_address' => $request->ip(),
                    'user_agent' => mb_substr((string) $request->userAgent(), 0, 2000),
                    'method' => $request->method(),
                    // Exclude query parameters, which can contain reset tokens or other secrets.
                    'url' => mb_substr($request->url(), 0, 2048),
                ];

                $recordOccurrence = function () use ($fingerprint, $occurredAt, $occurrence, $user, $request, $sourceFile, $sourceLine, $exception, $message, $e) {
                    DB::transaction(function () use ($fingerprint, $occurredAt, $occurrence, $user, $request, $sourceFile, $sourceLine, $exception, $message, $e) {
                        $error = UserError::where('fingerprint', $fingerprint)->lockForUpdate()->first();

                        if ($error) {
                            $occurrences = $error->occurrences ?? [];
                            $occurrences[] = $occurrence;
                            $error->update([
                                'occurrences' => $occurrences,
                                'occurrence_count' => count($occurrences),
                                'last_seen_at' => $occurredAt,
                                // A new occurrence means the issue needs attention again.
                                'status' => 'pending',
                            ]);

                            return;
                        }

                        UserError::create([
                            'user_id' => $user?->id,
                            'occurred_at' => $occurredAt,
                            'last_seen_at' => $occurredAt,
                            'occurrence_count' => 1,
                            'occurrences' => [$occurrence],
                            'fingerprint' => $fingerprint,
                            'source_file' => $sourceFile,
                            'source_line' => $sourceLine,
                            'ip_address' => $request->ip(),
                            'user_agent' => $occurrence['user_agent'],
                            'method' => $request->method(),
                            'url' => $occurrence['url'],
                            'exception' => $exception,
                            'message' => $message,
                            'trace' => mb_substr($e->getTraceAsString(), 0, 60000),
                            'status' => 'pending',
                        ]);
                    });
                };

                try {
                    $recordOccurrence();
                } catch (QueryException $e) {
                    // A concurrent request may have inserted the same fingerprint first.
                    $recordOccurrence();
                }
            } catch (Throwable $loggingError) {
                // Do not let a database logging failure replace the original exception.
                logger()->error('Kullanıcı hatası veritabanına kaydedilemedi: '.$loggingError->getMessage());
            }
        });
    }

    public function render($request, Throwable $e)
    {
        $response = parent::render($request, $e);

        if ($request->expectsJson() || (! $response->isClientError() && ! $response->isServerError())) {
            return $response;
        }

        $statusCode = $response->getStatusCode();
        $errors = [
            401 => ['title' => 'Giriş yapmanız gerekiyor', 'message' => 'Bu sayfayı görüntülemek için hesabınıza giriş yapın.'],
            403 => ['title' => 'Erişim izniniz yok', 'message' => 'Bu sayfayı görüntüleme yetkiniz bulunmuyor.'],
            404 => ['title' => 'Sayfa bulunamadı', 'message' => 'Aradığınız sayfa veya içerik burada olmayabilir.'],
            419 => ['title' => 'Oturum süresi doldu', 'message' => 'Güvenliğiniz için oturumunuz yenilendi. Lütfen sayfayı tekrar deneyin.'],
            429 => ['title' => 'Çok fazla istek gönderdiniz', 'message' => 'Kısa sürede çok fazla istek aldık. Biraz bekleyip tekrar deneyin.'],
            500 => ['title' => 'Bir sorun oluştu', 'message' => 'İsteğiniz şu anda tamamlanamadı. Lütfen biraz sonra tekrar deneyin.'],
            503 => ['title' => 'Hizmet geçici olarak kullanılamıyor', 'message' => 'Site kısa süreliğine bakımda olabilir. Lütfen daha sonra tekrar deneyin.'],
        ];

        $error = $errors[$statusCode] ?? [
            'title' => 'İstek tamamlanamadı',
            'message' => 'İsteğiniz işlenirken bir sorun oluştu. Lütfen tekrar deneyin.',
        ];

        return response()->view('errors.generic', array_merge($error, [
            'statusCode' => $statusCode,
        ]), $statusCode, $response->headers->all());
    }
}
