<?php
// Cleanup helper has been disabled to avoid accidental deletion of real data.
http_response_code(200);
echo "This cleanup helper is disabled. Use the admin UI or a targeted SQL script to remove test users.\n";
exit(0);
