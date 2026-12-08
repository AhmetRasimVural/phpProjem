<?php
// Klasore dogrudan erisimi engellemek icin 403 yaniti dondurur.
http_response_code(403);
exit('Bu dizine dogrudan erisim yasaktir.');
