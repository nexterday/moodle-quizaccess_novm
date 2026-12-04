// This file is part of Moodle - http://moodle.org/

/**
 * Collects basic GPU/hardware info and puts it in the hidden preflight field.
 *
 * @module     quizaccess_novm/detect
 */

const collect = () => {
    const report = {
        renderer: '',
        vendor: '',
        cores: navigator.hardwareConcurrency || 0,
        memory: navigator.deviceMemory || 0,
        screen: [window.screen.width, window.screen.height],
    };
    try {
        const canvas = document.createElement('canvas');
        const gl = canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
        if (gl) {
            const ext = gl.getExtension('WEBGL_debug_renderer_info');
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

export const init = () => {
    const field = document.querySelector('input[name="novmreport"]');
    if (field) {
        field.value = JSON.stringify(collect());
    }
};
