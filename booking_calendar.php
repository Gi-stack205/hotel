<?php
require 'config.php';require 'helpers.php';require 'csrf.php';
$id=(int)($_GET['id']??0);$t=$_GET['t']??'';
if(!booking_token_verify($id,$t)||!($b=fetch_booking($conn,$id))||$b['payment_status']!=='Paid'||!in_array($b['status'],['Confirmed','Checked in','Checked out'],true)){http_response_code(403);exit('Calendar unavailable');}
header('Content-Type: text/calendar; charset=utf-8');header('Content-Disposition: attachment; filename="lorence-stay.ics"');
echo "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Lorence//Stay//EN\r\nBEGIN:VEVENT\r\nUID:lorence-$id@hotel.local\r\nDTSTAMP:".gmdate('Ymd\THis\Z')."\r\nDTSTART;VALUE=DATE:".str_replace('-','',$b['check_in'])."\r\nDTEND;VALUE=DATE:".str_replace('-','',$b['check_out'])."\r\nSUMMARY:Lorence Grand Hotel stay\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
