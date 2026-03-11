<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SiteSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string $view = 'filament.pages.site-settings';

    protected static ?string $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return 'Site Settings';
    }

    public function mount(): void
    {
        $settings = Setting::getGroup('site');
        $setting = static fn (string $key, mixed $default = null): mixed => $settings[$key] ?? Setting::get($key, $default);
        $gallery = static function (mixed $value): array {
            if (is_array($value)) {
                return array_values(array_filter($value, fn ($item) => is_string($item) && $item !== ''));
            }

            if (is_string($value) && $value !== '') {
                return [$value];
            }

            return [];
        };

        $this->form->fill([
            'site_name_zh_hans' => $setting('site_name_zh_hans', 'Portfolio Website'),
            'site_name_zh_hant' => $setting('site_name_zh_hant', 'Portfolio Website'),
            'site_name_en' => $setting('site_name_en', 'Portfolio Website'),
            'site_description_zh_hans' => $setting('site_description_zh_hans', ''),
            'site_description_zh_hant' => $setting('site_description_zh_hant', ''),
            'site_description_en' => $setting('site_description_en', ''),
            'home_hero_background' => $setting('home_hero_background', ''),
            'home_hero_background_light_gallery' => $gallery($setting('home_hero_background_light_gallery', [])),
            'home_hero_background_dark_gallery' => $gallery($setting('home_hero_background_dark_gallery', [])),
            'seo_keywords' => $setting('seo_keywords', ''),
            'contact_email' => $setting('contact_email', ''),
            'social_github' => $setting('social_github', ''),
            'social_google_scholar' => $setting('social_google_scholar', ''),
            'social_xiaohongshu' => $setting('social_xiaohongshu', ''),
            'social_bilibili' => $setting('social_bilibili', ''),
            'social_wechat' => $setting('social_wechat', ''),
            'social_youtube' => $setting('social_youtube', ''),
            'social_zhihu' => $setting('social_zhihu', ''),
            'profile_avatar_url' => $setting('profile_avatar_url', ''),
            'profile_name_zh_hans' => $setting('profile_name_zh_hans', ''),
            'profile_name_zh_hant' => $setting('profile_name_zh_hant', ''),
            'profile_name_en' => $setting('profile_name_en', ''),
            'profile_headline_zh_hans' => $setting('profile_headline_zh_hans', ''),
            'profile_headline_zh_hant' => $setting('profile_headline_zh_hant', ''),
            'profile_headline_en' => $setting('profile_headline_en', ''),
            'profile_education_zh_hans' => $setting('profile_education_zh_hans', ''),
            'profile_education_zh_hant' => $setting('profile_education_zh_hant', ''),
            'profile_education_en' => $setting('profile_education_en', ''),
            'profile_statement_zh_hans' => $setting('profile_statement_zh_hans', ''),
            'profile_statement_zh_hant' => $setting('profile_statement_zh_hant', ''),
            'profile_statement_en' => $setting('profile_statement_en', ''),
            'comment_moderation' => $setting('comment_moderation', 'manual'),
            'comment_rate_limit' => $setting('comment_rate_limit', 10),
            'media_signed_url_expiry' => $setting('media_signed_url_expiry', 30),
            'watermark_text' => $setting('watermark_text', ''),
            'watermark_opacity' => $setting('watermark_opacity', 0.3),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('Settings')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Site Info')
                            ->schema([
                                Forms\Components\Section::make('Site Name')
                                    ->schema([
                                        Forms\Components\TextInput::make('site_name_zh_hans')->label('Site Name (Simplified Chinese)')->required(),
                                        Forms\Components\TextInput::make('site_name_zh_hant')->label('Site Name (Traditional Chinese)')->required(),
                                        Forms\Components\TextInput::make('site_name_en')->label('Site Name (English)')->required(),
                                    ])
                                    ->columns(3),
                                Forms\Components\Section::make('Site Description')
                                    ->schema([
                                        Forms\Components\Textarea::make('site_description_zh_hans')->label('Description (Simplified Chinese)')->rows(2),
                                        Forms\Components\Textarea::make('site_description_zh_hant')->label('Description (Traditional Chinese)')->rows(2),
                                        Forms\Components\Textarea::make('site_description_en')->label('Description (English)')->rows(2),
                                    ])
                                    ->columns(3),
                                Forms\Components\TextInput::make('home_hero_background')->label('Home Hero Background URL'),
                                Forms\Components\Section::make('Home Hero Background Albums')
                                    ->description('Upload separate background galleries for light and dark themes.')
                                    ->schema([
                                        Forms\Components\FileUpload::make('home_hero_background_light_gallery')
                                            ->label('Light Theme Gallery')
                                            ->disk('public')
                                            ->directory('home-hero/light')
                                            ->visibility('public')
                                            ->image()
                                            ->multiple()
                                            ->reorderable()
                                            ->maxFiles(30)
                                            ->imagePreviewHeight('120')
                                            ->helperText('These images are shown when the site is in light mode.'),
                                        Forms\Components\FileUpload::make('home_hero_background_dark_gallery')
                                            ->label('Dark Theme Gallery')
                                            ->disk('public')
                                            ->directory('home-hero/dark')
                                            ->visibility('public')
                                            ->image()
                                            ->multiple()
                                            ->reorderable()
                                            ->maxFiles(30)
                                            ->imagePreviewHeight('120')
                                            ->helperText('These images are shown when the site is in dark mode.'),
                                    ])
                                    ->columns(2),
                                Forms\Components\TextInput::make('seo_keywords')->label('SEO Keywords')->helperText('Comma separated'),
                            ]),

                        Forms\Components\Tabs\Tab::make('About Profile')
                            ->schema([
                                Forms\Components\TextInput::make('profile_avatar_url')->label('Avatar URL'),
                                Forms\Components\Section::make('Basic Info')
                                    ->schema([
                                        Forms\Components\TextInput::make('profile_name_zh_hans')->label('Name (Simplified Chinese)'),
                                        Forms\Components\TextInput::make('profile_name_zh_hant')->label('Name (Traditional Chinese)'),
                                        Forms\Components\TextInput::make('profile_name_en')->label('Name (English)'),
                                        Forms\Components\TextInput::make('profile_headline_zh_hans')->label('Headline (Simplified Chinese)'),
                                        Forms\Components\TextInput::make('profile_headline_zh_hant')->label('Headline (Traditional Chinese)'),
                                        Forms\Components\TextInput::make('profile_headline_en')->label('Headline (English)'),
                                        Forms\Components\TextInput::make('profile_education_zh_hans')->label('Education (Simplified Chinese)'),
                                        Forms\Components\TextInput::make('profile_education_zh_hant')->label('Education (Traditional Chinese)'),
                                        Forms\Components\TextInput::make('profile_education_en')->label('Education (English)'),
                                    ])
                                    ->columns(3),
                                Forms\Components\Section::make('Personal Statement')
                                    ->schema([
                                        Forms\Components\Textarea::make('profile_statement_zh_hans')->label('Statement (Simplified Chinese)')->rows(3),
                                        Forms\Components\Textarea::make('profile_statement_zh_hant')->label('Statement (Traditional Chinese)')->rows(3),
                                        Forms\Components\Textarea::make('profile_statement_en')->label('Statement (English)')->rows(3),
                                    ])
                                    ->columns(3),
                                Forms\Components\Placeholder::make('about_help')
                                    ->label('')
                                    ->content('Detailed sections such as education, publications, internships and awards are managed in Profile Sections.'),
                            ]),

                        Forms\Components\Tabs\Tab::make('Contact & Social')
                            ->schema([
                                Forms\Components\TextInput::make('contact_email')->label('Contact Email')->email(),
                                Forms\Components\TextInput::make('social_github')->label('GitHub')->url(),
                                Forms\Components\TextInput::make('social_google_scholar')->label('Google Scholar')->url(),
                                Forms\Components\TextInput::make('social_xiaohongshu')->label('Xiaohongshu')->url(),
                                Forms\Components\TextInput::make('social_bilibili')->label('Bilibili')->url(),
                                Forms\Components\TextInput::make('social_youtube')->label('YouTube')->url(),
                                Forms\Components\TextInput::make('social_zhihu')->label('Zhihu')->url(),
                                Forms\Components\TextInput::make('social_wechat')->label('WeChat ID'),
                            ])
                            ->columns(2),

                        Forms\Components\Tabs\Tab::make('Comments')
                            ->schema([
                                Forms\Components\Select::make('comment_moderation')
                                    ->label('Moderation Mode')
                                    ->options([
                                        'auto' => 'Auto Approve',
                                        'manual' => 'Manual Review',
                                        'verified' => 'Auto for Verified Users',
                                    ])
                                    ->required(),
                                Forms\Components\TextInput::make('comment_rate_limit')
                                    ->label('Rate Limit (per minute)')
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(100),
                            ]),

                        Forms\Components\Tabs\Tab::make('Media')
                            ->schema([
                                Forms\Components\TextInput::make('media_signed_url_expiry')
                                    ->label('Signed URL Expiry (minutes)')
                                    ->numeric()
                                    ->minValue(5)
                                    ->maxValue(1440),
                                Forms\Components\TextInput::make('watermark_text')->label('Watermark Text'),
                                Forms\Components\TextInput::make('watermark_opacity')
                                    ->label('Watermark Opacity')
                                    ->numeric()
                                    ->minValue(0.1)
                                    ->maxValue(1)
                                    ->step(0.1),
                            ]),
                    ])
                    ->columnSpanFull(),
            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Save Settings')
                ->submit('save'),
            Action::make('export_resume_zh_hans')
                ->label('Export Resume (Simplified Chinese)')
                ->url(fn () => route('profile.resume.export', ['locale' => 'zh-hans']))
                ->openUrlInNewTab(),
            Action::make('export_resume_zh_hant')
                ->label('Export Resume (Traditional Chinese)')
                ->url(fn () => route('profile.resume.export', ['locale' => 'zh-hant']))
                ->openUrlInNewTab(),
            Action::make('export_resume_en')
                ->label('Export Resume (English)')
                ->url(fn () => route('profile.resume.export', ['locale' => 'en']))
                ->openUrlInNewTab(),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach ($data as $key => $value) {
            Setting::set($key, $value, 'site', true);
        }

        Notification::make()
            ->title('Settings saved successfully')
            ->success()
            ->send();
    }
}
