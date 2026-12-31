<?php
// The modern console and its export work for a user without the Monitors permission who was given single
// monitors.
//
// Run as: php tests/php/test_modern_console_access.php [root]
function canView($area) { return $GLOBALS['global']; }
class StubUser {
  function __construct(private $ids) {}
  function viewableMonitorIds() { return $this->ids; }
}
$web = ($argv[1] ?? __DIR__.'/../..').'/web/';
$checks = array();
foreach (array('the console'=>'skins/modern/views/console.php', 'the export'=>'ajax/console.php') as $what=>$file) {
  if (!preg_match('/^( *)if \(!canView\(\'Monitors\'\).*?^\1\}/ms', file_get_contents($web.$file), $m)) { echo "FAIL - check not found in $file\n"; exit(1); }
  $checks[$what] = $m[0];
}
function ajaxError($message) {}
# Each check returns when it refuses
function opened($code, $user) {
  return eval($code.' return true;') === true;
}
$failures = 0;
foreach (array(
  array('the Monitors permission', true, array(1, 2), true),
  array('the Monitors permission, no monitors yet', true, array(), true),
  array('one monitor given', false, array(2), true),
  array('no monitor', false, array(), false),
) as list($name, $global, $ids, $want)) {
  foreach ($checks as $what=>$code) {
    if (opened($code, new StubUser($ids)) === $want) echo "ok - $what: $name\n";
    else { $failures++; echo "FAIL - $what: $name\n"; }
  }
}
exit($failures ? 1 : 0);
