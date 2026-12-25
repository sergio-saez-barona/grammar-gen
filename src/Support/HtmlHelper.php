<?php
/*
 * HtmlHelper.php
 *
 * Copyright 2013 Sergio Saez <ssaez@disca.upv.es>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston,
 * MA 02110-1301, USA.
 *
 *
 */

namespace Ssaezba\GrammarGen\Support;

class HtmlHelper
{

    public static function header($title)
    {
        ?>
        <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN"
                "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
        <html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">

        <head>
            <title><?= $title ?></title>
            <meta http-equiv="content-type" content="text/html;charset=utf-8"/>
            <style>
                body {
                    background-color: white;
                }

                p {
                    margin-left: 2em;
                }

                h1 {
                    text-align: center;
                }

                h2 {
                    border-bottom: thin solid black;
                }

                h3 {
                    color: #806600;
                    margin-left: 0.5em;
                }

                code {
                    font-size: larger;
                }

                a.token-name {
                    text-decoration: none;
                }

                .rule-box {
                    border: thin solid grey;
                    box-shadow: 4px 4px #aaaaaa;
                    margin: 1em auto;
                }

                .token-box {
                    border: thin solid grey;
                    box-shadow: 4px 4px #aaaaaa;
                    margin: 1em auto;
                }

                .rule {
                    width: 90%;
                    background-color: #FFF5CC;
                    margin: 1em 2em;
                    padding: 0.5em;
                    border: thin solid #ccc;
                }

                .rule td {
                    vertical-align: top;
                    padding: 0.2em;
                }

                .rule td.def {
                }

                .rule td.assign {
                    white-space: nowrap;
                    width: 1em;
                    text-align: right;
                }

                .rule td.name {
                    white-space: nowrap;
                    font-weight: bold;
                    width: 5em;
                }

                .rule .factor-name {
                    color: #48f;
                }

                .rule .null {
                    color: #888;
                }

                .rule .terminal, .rule .regexp {
                    font-weight: bold;
                    color: #080;
                }

                .rule a {
                    font-weight: bold;
                    text-decoration: none;
                    color: black;
                }

                .rule a:hover {
                    text-decoration: underline;
                    background-color: #FFFCF0;
                }

                .railroad {
                    font-weight: normal;
                    margin-left: 1em;
                }

                svg {
                    background-color: #ffffee;
                    padding: 0 1em;
                    border: thin solid lightgrey;
                }
            </style>
        </head>
        <body>
        <?php

    } // end header

    public static function footer()
    {

        echo "</body>";
        echo "</html>";

    } // end footer

    public static function tokenHeader(Tags $t, $type, $name, $showMenu = false, $markdown = false)
    {

        $lcname = strtolower($name);

        if ($markdown) {
            $t->compact_h3("{$name}");
        } else {
            $t->open_table(".token-header");
            $t->open_tr();
            $t->open_td();
            $t->open_a(array("class" => "token-name", "name" => "$type-$lcname", "href" => "#$type-$lcname"));
            $t->compact_h3("$name::");
            $t->close_a();
            $t->close_td();
            if ($showMenu) {
                $t->open_td(".menu");
//      $t->compact_a("[back]", array("class" => "token-back", "href" => "#$type-$lcname"));
                $t->compact_a("[undo]", array("class" => "token-undo", "href" => "#$type-$lcname"));
                $t->compact_a("[hide]", array("class" => "token-hide", "href" => "#$type-$lcname"));
                $t->close_td();
            }
            $t->close_tr();
            $t->close_table();
        }

    } // end tokenHeader

} // end class HtmlHelper
