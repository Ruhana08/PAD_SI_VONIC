<?php
$s = @stream_socket_client('tcp://sandbox.smtp.mailtrap.io:587', $e, $m, 10);
echo $s ? fgets($s) : "GAGAL: $m";
