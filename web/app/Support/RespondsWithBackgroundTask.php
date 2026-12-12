<?php

namespace App\Support;

use App\Models\BackgroundTask;
use App\Services\BackgroundTaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait RespondsWithBackgroundTask
{
    protected function isBackgroundTaskRequest(Request $request): bool
    {
        return $request->expectsJson() || $request->header('X-M3-Background-Task') === '1';
    }

    protected function prepareBackgroundExecution(int $seconds = 120): void
    {
        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(true);
        }
        if (function_exists('set_time_limit')) {
            @set_time_limit($seconds);
        }
    }

    protected function backgroundTasks(): BackgroundTaskService
    {
        return app(BackgroundTaskService::class);
    }

    protected function bgSuccess(
        Request $request,
        string $message,
        ?string $redirectUrl = null,
        ?BackgroundTask $task = null,
        bool $instantRedirect = false,
        array $extraSession = []
    ): JsonResponse|RedirectResponse {
        if ($this->isBackgroundTaskRequest($request)) {
            $payload = [
                'success' => true,
                'message' => $message,
            ];
            if ($redirectUrl !== null) {
                $payload['redirect_url'] = $redirectUrl;
            }
            if ($instantRedirect) {
                $payload['instant_redirect'] = true;
            }
            if ($task !== null) {
                $payload['task'] = $task->toApiArray();
            }
            return response()->json($payload);
        }

        $redirect = $redirectUrl !== null ? redirect()->to($redirectUrl) : back();
        foreach ($extraSession as $k => $v) {
            $redirect->with($k, $v);
        }
        return $redirect->with('success', $message);
    }

    protected function bgError(
        Request $request,
        string $message,
        int $status = 422,
        ?string $redirectUrl = null,
        ?BackgroundTask $task = null,
        bool $withInput = false
    ): JsonResponse|RedirectResponse {
        if ($this->isBackgroundTaskRequest($request)) {
            $payload = [
                'success' => false,
                'message' => $message,
            ];
            if ($redirectUrl !== null) {
                $payload['redirect_url'] = $redirectUrl;
            }
            if ($task !== null) {
                $payload['task'] = $task->toApiArray();
            }
            return response()->json($payload, $status);
        }

        $redirect = $redirectUrl !== null ? redirect()->to($redirectUrl) : back();
        if ($withInput) {
            $redirect->withInput();
        }
        return $redirect->with('error', $message);
    }
}
