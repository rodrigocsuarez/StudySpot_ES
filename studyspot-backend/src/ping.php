<?php
header('Content-Type: text/plain');
echo @filemtime('/proc/1') ?: 0;
