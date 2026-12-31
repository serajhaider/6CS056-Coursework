<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\User;
use App\Services\Reservations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CalendarRaceTest extends TestCase
{
    /** Two connections must see committed setup data. The base class still checks the target database. */
    public function refreshDatabase(): void
    {
        if (DB::getDriverName() !== 'mysql' || ! function_exists('pcntl_fork')) {
            $this->markTestSkipped('Run on isolated MySQL with pcntl.');
        }
        $this->artisan('migrate')->assertSuccessful();
    }

    public function test_only_one_customer_can_reserve_the_same_time_on_separate_mysql_connections(): void
    {
        $p = Package::factory()->create();
        $start = now()->addDays(2)->startOfHour();
        $slot = $p->photographer->slots()->create(['start' => $start, 'end' => $start->copy()->addHours(2), 'status' => 'open'])->refresh();
        $users = User::factory()->count(2)->create();
        $draft = ['package' => $p->id, 'quote' => app(Reservations::class)->quote($p, $slot), 'data' => ['date' => $slot->start->setTimezone('Asia/Kathmandu')->toDateString(), 'slot' => $slot->id, 'name' => 'Test', 'phone' => '12345678']];
        DB::disconnect();
        [$reader,$writer] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
        $pid = pcntl_fork();
        if ($pid === -1) {
            $this->fail('Could not fork');
        }
        if (! $pid) {
            fclose($writer);
            fread($reader, 1);
            $result = $this->attempt($users[0], $p, $draft);
            exit($result);
        }
        fclose($reader);
        fwrite($writer, '1');
        $result = $this->attempt($users[1], $p, $draft);
        pcntl_waitpid($pid, $status);
        $this->assertTrue(pcntl_wifexited($status));
        $this->assertEqualsCanonicalizing([0, 1], [$result, pcntl_wexitstatus($status)]);
        $this->assertSame(1, $slot->bookings()->count());
        $slot->bookings()->delete();
        $slot->delete();
        $p->delete();
        $users->each->delete();
        $p->photographer->delete();
        $p->location->delete();
        $p->category->delete();
    }

    private function attempt(User $user, Package $package, array $draft): int
    {
        try {
            app(Reservations::class)->reserve($user, $package, (string) Str::uuid(), $draft + ['user' => $user->id]);

            return 0;
        } catch (HttpException $e) {
            return $e->getStatusCode() === 409 ? 1 : 2;
        }
    }
}
