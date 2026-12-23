<?php
require __DIR__.'/../../vendor/autoload.php';
use League\Csv\Serializer\{CastToDate, Denormalizer, MapCell, MappingFailed, TypeCastingFailed};
class A { #[MapCell(cast: CastToDate::class)] public mixed $d; }
class U { public $d; }
class F { #[MapCell(cast: CastToDate::class, options: ['format' => '!Y-m-d'])] public mixed $d; }
class D { #[MapCell(cast: CastToDate::class, options: ['className' => DateTime::class])] public mixed $d; }
$mode = $argv[1]; $bad = 0;
foreach ([['A', '2024-02-31', 'bad'], ['F', '2024-02-31', 'bad'], ['D', '2024-02-31', 'bad'],
          ['A', '2024-03-05', DateTimeImmutable::class], ['F', '2024-03-05', DateTimeImmutable::class], ['D', '2024-03-05', DateTime::class]] as [$c, $v, $want]) {
    try { $d = Denormalizer::assign($c, ['d' => $v])->d; $got = $d::class; $text = $got.' '.$d->format('Y-m-d'); $dateOk = $d->format('Y-m-d') === $v; }
    catch (Throwable $e) { $got = $e::class; $text = $got.': '.$e->getMessage(); $dateOk = true; }
    $expected = $mode === 'master' ? MappingFailed::class : ($want === 'bad' ? TypeCastingFailed::class : $want);
    $ok = $got === $expected && $dateOk; $bad += (int) !$ok;
    echo "PROBE $mode ", $ok ? 'ok' : 'UNEXPECTED', " $c $v => $text\n";
}
foreach (['Nope', DateTimeInterface::class, DateTimeZone::class] as $cn) {
    foreach (['A', 'U'] as $c) {
        try { (new CastToDate(new ReflectionProperty($c, 'd')))->setOptions(className: $cn); $ok = false; $text = 'accepted'; }
        catch (Throwable $e) { $named = $mode === 'master' && $c === 'A' ? '`mixed` but' : '`DateTimeInterface` but'; $text = $e::class.': '.$e->getMessage(); $ok = $e instanceof MappingFailed && str_contains($text, $named); }
        $bad += (int) !$ok; echo "PROBE $mode ", $ok ? 'ok' : 'UNEXPECTED', " className=$cn $c => $text\n";
    }
}
exit($bad ? 1 : 0);
