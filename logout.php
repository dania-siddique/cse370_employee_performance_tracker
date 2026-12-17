<?php
require_once __DIR__ . '/includes/auth.php';

logout_user();
session_start();                 // fresh session just to carry the message
flash('success', 'You have been logged out.');
redirect('login.php');
