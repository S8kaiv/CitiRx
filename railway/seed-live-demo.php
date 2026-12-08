<?php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (getenv('CITIRX_DEMO_DEPLOYMENT')!=='true') throw new RuntimeException('Missing demo deployment marker.');
$adminPassword=getenv('CITIRX_DEMO_ADMIN_PASSWORD');
$samplePassword=getenv('CITIRX_DEMO_SAMPLE_PASSWORD');
$staffPassword=getenv('CITIRX_DEMO_STAFF_PASSWORD');
if (!$adminPassword || !$samplePassword || !$staffPassword) throw new RuntimeException('Missing demo credentials.');
$data=json_decode(file_get_contents(__DIR__.'/demo-data.json'),true,512,JSON_THROW_ON_ERROR);
DB::transaction(function() use ($data,$adminPassword,$samplePassword,$staffPassword) {
    $pilot=DB::table('pilot_controls')->lockForUpdate()->first();
    if (!$pilot) throw new RuntimeException('Pilot configuration missing.');
    if (DB::table('users')->where('email','mockboard-admin@citirx.test')->exists()) return;
    if (DB::table('users')->exists() || DB::table('questions')->exists()) throw new RuntimeException('Demo bootstrap requires a fresh database.');
    DB::table('research_form_versions')->delete();
    foreach ($data['cohorts'] as &$cohort) {
        $cohort['post_test_opens_at']=now()->subDay()->toDateTimeString();
        $cohort['post_test_closes_at']=now()->addDays(30)->toDateTimeString();
    }
    unset($cohort);
    foreach ($data['users'] as &$user) {
        $password=match ($user['role']) {
            'admin'=>$adminPassword,
            'dean','faculty'=>$staffPassword,
            default=>$samplePassword,
        };
        $user['password']=Hash::make($password);
    }
    unset($user);
    foreach (['tiers','levels','tos_domains','tos_competencies','cohorts','users','research_form_versions','questions','question_choices','micro_pearls','user_knowledge_states','assessment_sessions','assessment_responses','response_telemetry_logs'] as $table) {
        foreach (array_chunk($data[$table],100) as $batch) DB::table($table)->insert($batch);
    }
    DB::table('pilot_controls')->where('pilot_control_id',$pilot->pilot_control_id)->update(['phase'=>'post_test_open','updated_at'=>now()]);
});
echo "Demo data ready.\n";

