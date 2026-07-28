<?php
$c = file_get_contents('c:/xampp/htdocs/VitaHome/BUG_REPORT.md');
$c = preg_replace('/### 🟠 BUG-035(.*?)ESTADO:\*\* 🔴 \*\*ABIERTO\*\*/s', '### 🟠 BUG-035$1ESTADO:** 🟢 **CERRADO (HOTFIX_005)**', $c);
$c = preg_replace('/### 🟠 BUG-036(.*?)ESTADO:\*\* 🔴 \*\*ABIERTO\*\*/s', '### 🟠 BUG-036$1ESTADO:** 🟢 **CERRADO (HOTFIX_005)**', $c);
file_put_contents('c:/xampp/htdocs/VitaHome/BUG_REPORT.md', $c);
echo "OK";
