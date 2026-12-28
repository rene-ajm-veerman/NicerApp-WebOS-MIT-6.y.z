<?php
require_once (__DIR__.'/../../boot.php');
global $naWebOS;
echo '<pre>'.json_encode([
    'dbsAdmin' => [
        'session' => $naWebOS->dbsAdmin->findConnection('couchdb')->cdb->getSession(),
        'mode' => $naWebOS->dbsAdmin->mode
    ],
    'dbs' => [
        'session' => $naWebOS->dbs->findConnection('couchdb')->cdb->getSession(),
        'mode' => $naWebOS->dbs->mode
    ]
],JSON_PRETTY_PRINT).'</pre>';
?>
