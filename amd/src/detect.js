// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Collects basic data about the graphics card and puts it into the hidden field of the check.
 *
 * @module     quizaccess_novm/detect
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define([], function() {
    var collect = function() {
        var report = {
            renderer: '',
            vendor: '',
            cores: navigator.hardwareConcurrency || 0,
            memory: navigator.deviceMemory || 0,
            screen: [window.screen.width, window.screen.height]
        };
        try {
            var canvas = document.createElement('canvas');
            var gl = canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
            if (gl) {
                var ext = gl.getExtension('WEBGL_debug_renderer_info');
                if (ext) {
                    report.renderer = String(gl.getParameter(ext.UNMASKED_RENDERER_WEBGL) || '');
                    report.vendor = String(gl.getParameter(ext.UNMASKED_VENDOR_WEBGL) || '');
                }
            }
        } catch (e) {
            // Leave renderer empty; the server will treat it as unverifiable.
        }
        return report;
    };

    return {
        init: function() {
            var field = document.querySelector('input[name="novmreport"]');
            if (field) {
                field.value = JSON.stringify(collect());
            }
        }
    };
});
