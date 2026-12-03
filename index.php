<?php
/*
    Easy-Aero
    Copyright (C) 2018 Matthieu Isorez

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, write to the Free Software
    Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA
*/
?>
<?php
	define("APP_ROOT",__DIR__);
	
	if (file_exists(APP_ROOT."/config/config.inc.php"))
	{
		require (APP_ROOT."/config/config.inc.php");
	}
	if (file_exists(APP_ROOT."/static/cache/config/variables.inc.php"))
	{
		require (APP_ROOT."/static/cache/config/variables.inc.php");
	}

	require(APP_ROOT."/version.php");

	$corefolder="core";

	chdir($corefolder);
	require("index.php");
?>
