<?php

use App\Models\Court;
use App\Services\Booking\BookingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

if (getenv('G0_DOCKER_FIXTURE') !== 'true') {
    throw new RuntimeException('Requires isolated compose fixture');
}
require dirname(__DIR__).'/g0/bootstrap.php';
config(['database.default'=>'g4_mysql','database.connections.g4_mysql'=>[
    'driver'=>'mysql','host'=>'mysql','port'=>3306,'database'=>'jbam_g0','username'=>'g0','password'=>'g0-fixture-only',
    'charset'=>'utf8mb4','collation'=>'utf8mb4_unicode_ci','prefix'=>'','strict'=>true,
]]);
if (Artisan::call('migrate',['--force'=>true]) !== 0) throw new RuntimeException(Artisan::output());
$court=Court::create(['name'=>'G4 Race','address'=>'Fixture','district'=>'Fixture','price'=>100000,'surfaces'=>'Mat','courts'=>2,'hours'=>'06:00–22:00']);
$body=['court_id'=>$court->id,'booking_date'=>now(BookingService::TZ)->addDays(3)->toDateString(),'slots'=>[['court_number'=>1,'start_time'=>'08:00','hours'=>2]],'payment_method'=>'venue'];
DB::disconnect();
$barrier='/tmp/g4-race-'.bin2hex(random_bytes(10));
$pids=[];
for ($i=0;$i<2;$i++) {
    $pid=pcntl_fork();
    if ($pid<0) throw new RuntimeException('Cannot fork');
    if ($pid===0) {
        DB::purge('g4_mysql');
        for ($n=0;!file_exists($barrier)&&$n<100;$n++) usleep(20000);
        try {
            app(BookingService::class)->create($body);
            exit(0);
        } catch (\Illuminate\Validation\ValidationException $e) {
            exit(array_key_exists('slots.0',$e->errors())?22:23);
        }
    }
    $pids[]=$pid;
}
touch($barrier);
$statuses=[];
foreach ($pids as $pid) {
    pcntl_waitpid($pid,$status);
    $statuses[]=pcntl_wexitstatus($status);
}
unlink($barrier);
sort($statuses);
DB::purge('g4_mysql');
if ($statuses!==[0,22] || DB::table('bookings')->where('court_id',$court->id)->count()!==1) throw new RuntimeException('Overbooking race: '.json_encode($statuses));
echo json_encode(['mysql'=>DB::selectOne('SELECT VERSION() AS v')->v,'migrations'=>DB::table('migrations')->count(),'race'=>['created','slot conflict'],'rows'=>1]).PHP_EOL;
