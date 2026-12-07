<?php

namespace App\Http\Controllers;

use App\Enums\PageFormType;
use App\Forms\ApplicationFields;
use App\Forms\PublicApplication;
use App\Jobs\NotifyApplication;
use App\Models\FormSubmission;
use App\Models\MembershipApplication;
use App\Models\Page;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipPeriod;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Filesystem;
use Throwable;

class PublicApplicationController extends Controller
{
    public function __invoke(Request $request, Page $page): RedirectResponse
    {
        $path = $page->path();
        $chain = PageController::resolve($path);
        $type = PublicApplication::typeOf($page);
        abort_unless($chain !== null && end($chain)->is($page) && $type !== null, 404);
        $target = $path.'#basvuru-formu';

        if (filled($request->input('company_website'))) {
            return $this->success($target, $page);
        }

        $form = new PublicApplication($type);
        $closed = $form->closedMessage();
        $token = $request->input('submission_token');
        $id = is_string($token) && strlen($token) < 4096
            ? $form->submissionId($token, $page, $request->session()->getId())
            : null;

        if ($closed !== null || $id === null) {
            return redirect($target)->withErrors(['form' => $closed ?? 'Formun süresi dolmuş veya çok hızlı gönderilmiş olabilir. Lütfen tekrar deneyin.']);
        }

        $records = match ($type) {
            PageFormType::Membership => MembershipApplication::query(),
            PageFormType::Scholarship => ScholarshipApplication::query(),
            default => FormSubmission::query()->where('type', $type->value),
        };

        if ($records->where('submission_token', $id)->exists()) {
            return $this->success($target, $page);
        }

        $rules = ApplicationFields::rules($type);
        $validator = Validator::make($request->all(), $rules + ['notice_read' => ['accepted']], [], ApplicationFields::labels($type) + ['notice_read' => 'KVKK aydınlatma beyanı']);

        if ($validator->fails()) {
            return $this->error($target, $request, $rules)->withErrors($validator);
        }

        try {
            $this->store($form, $validator->safe()->except(['notice_read']), $id);
        } catch (UniqueConstraintViolationException $exception) {
            if (! $records->exists()) {
                return $this->storageError($target, $request, $rules, $type, $exception);
            }
        } catch (ValidationException $exception) {
            return $this->error($target, $request, $rules)->withErrors($exception->errors());
        } catch (Throwable $exception) {
            return $this->storageError($target, $request, $rules, $type, $exception);
        }

        return $this->success($target, $page);
    }

    /** @param array<string, mixed> $data */
    private function store(PublicApplication $form, array $data, string $id): void
    {
        $documents = $data['documents'] ?? [];
        unset($data['documents']);
        $media = [];
        $notify = filled(NotifyApplication::recipient($form->type));

        try {
            $record = DB::transaction(function () use ($form, $data, $id, $notify, $documents, &$media): MembershipApplication|ScholarshipApplication|FormSubmission {
                $submissionType = $form->type->submissionType();
                $record = match ($form->type) {
                    PageFormType::Scholarship => new ScholarshipApplication($data + ['scholarship_period_id' => $this->openPeriod($form)]),
                    PageFormType::Membership => new MembershipApplication($data),
                    default => new FormSubmission(['type' => $submissionType, 'data' => $data]),
                };

                $record->forceFill([
                    'submission_token' => $id,
                    'consent_text_id' => $form->notice?->id,
                    'consented_at' => now(),
                    'notice_status' => $notify ? 'queued' : 'unconfigured',
                ])->save();

                if ($record instanceof ScholarshipApplication && is_array($documents)) {
                    foreach ($documents as $file) {
                        if ($file instanceof UploadedFile) {
                            $media[] = $record->addMedia($file)->usingFileName(Str::uuid().'.'.$file->guessExtension())->toMediaCollection('documents');
                        }
                    }
                }

                return $record;
            });
        } catch (Throwable $exception) {
            foreach ($media as $file) {
                app(Filesystem::class)->removeAllFiles($file);
            }

            throw $exception;
        }

        if ($notify) {
            try {
                NotifyApplication::dispatch($form->type, (int) $record->getKey());
            } catch (Throwable $exception) {
                $record->forceFill(['notice_status' => 'failed'])->saveQuietly();
                Log::warning('Başvuru bildirimi kuyruğa alınamadı.', ['type' => $form->type->value, 'exception' => $exception::class]);
            }
        }
    }

    private function openPeriod(PublicApplication $form): int
    {
        $period = ScholarshipPeriod::query()->lockForUpdate()->find($form->period?->id);

        if ($period === null || ! $period->isOpen()) {
            throw ValidationException::withMessages(['form' => 'Burs başvuruları şu anda kapalı.']);
        }

        return (int) $period->getKey();
    }

    private function success(string $target, Page $page): RedirectResponse
    {
        return redirect($target)->with('application_received', $page->id);
    }

    /** @param array<string, array<int, mixed>> $rules */
    private function error(string $target, Request $request, array $rules): RedirectResponse
    {
        $private = [...MembershipApplication::ENCRYPTED_FIELDS, ...ScholarshipApplication::ENCRYPTED_FIELDS, 'message', 'statement', 'student_number'];
        $keys = array_diff(array_keys($rules), $private);

        return redirect($target)->withInput(array_filter($request->only($keys), 'is_scalar'));
    }

    /** @param array<string, array<int, mixed>> $rules */
    private function storageError(string $target, Request $request, array $rules, PageFormType $type, Throwable $exception): RedirectResponse
    {
        Log::error('Başvuru kaydedilemedi.', ['type' => $type->value, 'exception' => $exception::class]);

        return $this->error($target, $request, $rules)->withErrors(['form' => 'Gönderiminiz kaydedilemedi. Lütfen tekrar deneyin.']);
    }
}
