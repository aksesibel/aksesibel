<?php

namespace Tests;

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\IssueCategory;
use App\Models\Report;
use App\Models\ReportingPeriod;
use App\Models\Role;
use App\Models\User;
use App\Models\Verification;
use App\Models\VerificationHistory;
use App\Models\VerificationStatus;
use Database\Seeders\DatabaseSeeder;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Exception\NoSuchAlertException;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use RuntimeException;

abstract class DuskTestCase extends BaseTestCase
{
    use DatabaseMigrations;

    protected const PASSWORD = 'sandi-uji-dusk-2026';

    protected User $admin;

    protected User $manager;

    protected User $officer;

    protected User $citizen;

    /**
     * Pengaman: tes mengosongkan database, jadi hanya boleh berjalan pada database khusus Dusk.
     */
    protected function setUpTraits()
    {
        $database = DB::connection()->getDatabaseName();

        if (! str_ends_with((string) $database, '_dusk')) {
            throw new RuntimeException("Tes Dusk dibatalkan: database '{$database}' tidak berakhiran _dusk. Periksa .env.dusk.local.");
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        Role::firstOrCreate(['role_name' => Role::FOLLOW_UP_OFFICER]);

        $this->admin = $this->makeUser('Admin', 'Admin Uji', 'admin@dusk.test');
        $this->manager = $this->makeUser(Role::FACILITY_MANAGER, 'Pengelola Uji', 'pengelola@dusk.test');
        $this->officer = $this->makeUser(Role::FOLLOW_UP_OFFICER, 'Petugas Uji', 'petugas@dusk.test');
        $this->citizen = $this->makeUser('Masyarakat', 'Warga Uji', 'warga@dusk.test');
    }

    protected function tearDown(): void
    {
        foreach (static::$browsers as $browser) {
            $browser->driver->manage()->deleteAllCookies();
        }

        parent::tearDown();
    }

    protected function makeUser(string $role, string $name, string $email): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => self::PASSWORD,
            'role_id' => Role::where('role_name', $role)->firstOrFail()->getKey(),
            'account_status' => 'active',
        ]);
    }

    protected function statusId(string $name): int
    {
        return VerificationStatus::where('status_name', $name)->firstOrFail()->getKey();
    }

    protected function facility(): Facility
    {
        return Facility::firstOrFail();
    }

    protected function makeReport(string $status, ?User $owner = null, string $title = 'Ramp terhalang pot'): Report
    {
        $period = ReportingPeriod::firstOrCreate(
            ['period_name' => 'Periode Uji'],
            ['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->endOfMonth()->toDateString()],
        );

        $report = Report::create([
            'report_number' => 'UJI-'.fake()->unique()->numerify('######'),
            'user_id' => ($owner ?? $this->citizen)->getKey(),
            'facility_id' => $this->facility()->getKey(),
            'issue_category_id' => IssueCategory::firstOrFail()->getKey(),
            'status_id' => $this->statusId($status),
            'period_id' => $period->getKey(),
            'incident_date' => now()->subDay()->toDateString(),
            'report_title' => $title,
            'description' => 'Laporan untuk uji otomatis.',
        ]);

        if ($status === 'Dalam Tindak Lanjut') {
            $verification = Verification::create([
                'report_id' => $report->getKey(),
                'verifier_id' => $this->admin->getKey(),
                'verification_result' => $status,
                'notes' => 'Laporan diverifikasi dan diteruskan ke tindak lanjut.',
                'verified_at' => now(),
            ]);

            VerificationHistory::create([
                'verification_id' => $verification->getKey(),
                'actor_id' => $this->admin->getKey(),
                'previous_status_id' => $this->statusId('Terverifikasi'),
                'new_status_id' => $this->statusId('Dalam Tindak Lanjut'),
                'notes' => 'Laporan diverifikasi dan diteruskan ke tindak lanjut.',
                'changed_at' => now(),
            ]);
        }

        return $report;
    }

    /** File gambar kecil untuk uji unggah. */
    protected function imagePath(): string
    {
        $path = sys_get_temp_dir().'/dusk-bukti.png';
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhWpBfQAAAABJRU5ErkJggg=='));

        return $path;
    }

    /** Tekan tombol, lalu setujui dialog konfirmasi bila muncul. */
    protected function submit(Browser $browser, string $selector): Browser
    {
        $browser->scrollIntoView($selector)->click($selector)->pause(300);

        try {
            $browser->driver->switchTo()->alert()->accept();
        } catch (NoSuchAlertException) {
            // Formulir ini tidak meminta konfirmasi.
        }

        return $browser->pause(500);
    }

    /** Centang radio/checkbox yang tampilannya disembunyikan oleh desain. */
    protected function choose(Browser $browser, string $selector): Browser
    {
        $browser->script('document.querySelector('.json_encode($selector).').click()');

        return $browser;
    }

    /** Tunggu sampai perubahan benar-benar tersimpan. */
    protected function eventually(callable $condition, string $message): void
    {
        $deadline = microtime(true) + 6;

        while (! $condition() && microtime(true) < $deadline) {
            usleep(200_000);
        }

        $this->assertTrue((bool) $condition(), $message);
    }

    /**
     * Prepare for Dusk test execution.
     */
    #[BeforeClass]
    public static function prepare(): void
    {
        if (! static::runningInSail()) {
            static::startChromeDriver(['--port=9515']);
        }
    }

    /**
     * Create the RemoteWebDriver instance.
     */
    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments(collect([
            $this->shouldStartMaximized() ? '--start-maximized' : '--window-size=1920,1080',
            '--disable-search-engine-choice-screen',
            '--disable-smooth-scrolling',
        ])->unless($this->hasHeadlessDisabled(), function (Collection $items) {
            return $items->merge([
                '--disable-gpu',
                '--headless=new',
            ]);
        })->all());

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY, $options
            )
        );
    }
}
