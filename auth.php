<?php
session_start();

if (!isset($_SESSION['id'])) {
	header("Location: login1.php");
	exit;
}