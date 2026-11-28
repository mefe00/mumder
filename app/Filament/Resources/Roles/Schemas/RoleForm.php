<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Support\Permissions;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoleForm
{
    /** Turkish headings of the permission groups, keyed by resource. */
    public const RESOURCE_LABELS = [
        'posts' => 'Haberler', 'galleries' => 'Galeriler', 'events' => 'Etkinlikler', 'projects' => 'Projeler',
        'pages' => 'Sayfalar', 'newsletters' => 'Bültenler', 'documents' => 'Belgeler', 'faqs' => 'Sık sorulan sorular',
        'services' => 'Hizmetler', 'stats' => 'Sayılarla MÜMDER', 'people' => 'Kişiler', 'boards' => 'Kurullar',
        'representatives' => 'Temsilciler', 'alumni' => 'Mezunlar', 'alumni_stories' => 'Mezun hikayeleri',
        'partner_institutions' => 'İş birliği kurumları', 'menu_items' => 'Menü', 'redirects' => 'Yönlendirmeler',
        'consent_texts' => 'Aydınlatma metinleri', 'form_submissions' => 'İletişim ve bağış gönderimleri',
        'membership_applications' => 'Üyelik başvuruları', 'scholarship_periods' => 'Burs dönemleri',
        'scholarship_applications' => 'Burs başvuruları', 'users' => 'Kullanıcılar', 'roles' => 'Roller',
        'activity_log' => 'İşlem kaydı', 'settings' => 'Site ayarları',
    ];

    private const ABILITY_LABELS = [
        'view_any' => 'Listele', 'view' => 'Görüntüle', 'create' => 'Oluştur', 'update' => 'Düzenle',
        'delete' => 'Sil', 'restore' => 'Geri al', 'force_delete' => 'Kalıcı sil', 'publish' => 'Yayınla',
        'export' => 'Dışa aktar', 'update_scholarship' => 'Burs sayfasını düzenle', 'manage_scholarship' => 'Burs sorularını yönet',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Rol')
                    ->schema([
                        TextInput::make('label')
                            ->label('Ad')
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Roller sabittir; adı değiştirilemez.'),
                    ]),
                Section::make('İzinler')
                    ->description('Kalıcı silme izinleri (iletişim, üyelik ve burs başvuruları) yalnız Süper Admin\'dedir ve başka role verilemez.')
                    ->schema(self::permissionGroups()),
            ]);
    }

    /**
     * One checkbox list per resource, offering only permissions that may be assigned to roles.
     *
     * @return array<int, CheckboxList>
     */
    private static function permissionGroups(): array
    {
        $assignable = Permissions::assignable();
        $groups = [];

        foreach (Permissions::RESOURCES as $resource) {
            $options = [];

            foreach ($assignable as $name) {
                if (str_starts_with($name, "{$resource}.")) {
                    $ability = substr($name, strlen($resource) + 1);
                    $options[$name] = self::ABILITY_LABELS[$ability] ?? $ability;
                }
            }

            if ($options === []) {
                continue;
            }

            $groups[] = CheckboxList::make("permissions.{$resource}")
                ->label(self::RESOURCE_LABELS[$resource])
                ->options($options)
                ->columns(5)
                ->bulkToggleable();
        }

        return $groups;
    }
}
