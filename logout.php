<?php
require_once __DIR__ . '/db_Config/bootstrap.php';

destroy_session_securely();
redirect('./index.php');
