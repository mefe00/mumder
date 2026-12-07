<?php

namespace App\Forms;

use App\Enums\PageFormType;
use App\Enums\PageTemplate;
use App\Models\ConsentText;
use App\Models\Page;
use App\Models\ScholarshipPeriod;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

final class PublicApplication
{
    private const MIN_SECONDS = 3;

    private const MAX_SECONDS = 7200;

    public readonly ?ConsentText $notice;

    public readonly ?ScholarshipPeriod $period;

    public function __construct(public readonly PageFormType $type)
    {
        $this->period = $type === PageFormType::Scholarship ? ScholarshipPeriod::current() : null;
        $this->notice = ConsentText::current($type->consentType());
    }

    public static function typeOf(Page $page): ?PageFormType
    {
        return match ($page->template) {
            PageTemplate::Contact => PageFormType::Contact,
            PageTemplate::Form => PageFormType::tryFrom((string) ($page->template_options['form_type'] ?? '')),
            default => null,
        };
    }

    public function closedMessage(): ?string
    {
        if ($this->type === PageFormType::Scholarship && $this->period === null) {
            return 'Burs başvuruları şu anda kapalı.';
        }

        return $this->notice === null || $this->notice->publicationIssue() !== null
            ? 'Bu form şu anda gönderime kapalı. Bilgi almak için derneğimizle iletişime geçebilirsiniz.'
            : null;
    }

    public function token(Page $page, string $sessionId): string
    {
        return Crypt::encrypt([
            'id' => Str::uuid()->toString(),
            'page' => $page->id,
            'session' => $sessionId,
            'notice' => $this->notice?->id,
            'period' => $this->period?->id,
            'issued' => now()->timestamp,
        ]);
    }

    public function submissionId(string $token, Page $page, string $sessionId): ?string
    {
        try {
            $value = Crypt::decrypt($token);
        } catch (DecryptException) {
            return null;
        }

        return is_array($value)
            && $value['page'] === $page->id
            && $value['session'] === $sessionId
            && $value['notice'] === $this->notice?->id
            && $value['period'] === $this->period?->id
            && $value['issued'] <= now()->timestamp - self::MIN_SECONDS
            && $value['issued'] >= now()->timestamp - self::MAX_SECONDS
            && is_string($value['id'])
            ? $value['id']
            : null;
    }
}
