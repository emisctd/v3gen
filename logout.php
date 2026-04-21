<?php
require_once 'includes/bootstrap.php';
session_destroy();
session_start();
flash('info', 'Berhasil logout.');
redirect('/login.php');
