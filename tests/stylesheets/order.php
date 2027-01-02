<?php
/**
 * Print order of compiled stylesheets (inc/stylesheets.php).
 *
 * Usage: wp eval-file tests/stylesheets/order.php, on a site running the theme. Writes nothing.
 */

// Random stylesheet graphs through WordPress' own WP_Styles: the order with groups compiled must equal the plain order with each group collapsed onto its first handle.
$order = static function (WP_Styles $s): array { $c = clone $s; $c->to_do = []; $c->all_deps($c->queue); return array_values(array_diff($c->to_do, $s->done)); };
mt_srand(11); $bad = 0; $grouped = 0; $pulled = 0;
for ($t = 0; $t < 20000; $t++) {
  $s = (new ReflectionClass('WP_Styles'))->newInstanceWithoutConstructor(); $n = mt_rand(4, 14); $ours = [];
  for ($i = 0; $i < $n; $i++) { $deps = []; for ($j = 0; $j < $i; $j++) if (mt_rand(0, 5) === 0) $deps[] = "h$j"; shuffle($deps); $s->add("h$i", "https://x.test/h$i.css", $deps); $ours["h$i"] = mt_rand(0, 2) > 0; }
  $q = range(0, $n - 1); shuffle($q); foreach (array_slice($q, 0, mt_rand(2, $n)) as $i) $s->enqueue("h$i");
  $plain = $order($s); $runs = []; $run = [];
  foreach ($plain as $h) { if ($ours[$h]) { $run[] = $h; continue; } if ($run) $runs[] = $run; $run = []; } if ($run) $runs[] = $run;
  $want = $plain; foreach ($runs as $r) { $want = array_values(array_diff($want, array_slice($r, 1))); if (count($r) > 1) $grouped++; }
  foreach ($runs as $r) stackless_theme_stylesheets_apply($r, 'https://x.test/c.css', $s);
  stackless_theme_stylesheets_keep_order($plain, $s);
  $got = $order($s); if ($got !== $want) { if ($bad++ < 2) echo implode(' ', $plain), ' | want ', implode(' ', $want), ' | got ', implode(' ', $got), "\n"; }
}
echo "$t graphs, $grouped groups, wrong order: $bad\n";
exit($bad ? 1 : 0);
