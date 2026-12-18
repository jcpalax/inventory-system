<?php

return [
    'desktop' => [
        'label' => 'Desktop',
        'sections' => [
            [
                'title' => 'A. Hardware Cleaning, Inspection and Preservation Activities',
                'items' => [
                    'monitor' => ['label' => 'Monitor', 'instruction' => 'Adjusted brightness/position'],
                    'keyboard' => ['label' => 'Keyboard', 'instruction' => 'Ensured proper responsiveness'],
                    'mouse' => ['label' => 'Mouse', 'instruction' => 'Ensured smooth tracking'],
                    'casing_vents' => ['label' => 'System Unit Casing & Cooling Vents', 'instruction' => 'Ensured proper ventilation/placement'],
                    'power_cables' => ['label' => 'Power Cables', 'instruction' => 'Inspected and secured/tightened; avoided strain'],
                    'network_devices' => ['label' => 'Network Connectivity Devices', 'instruction' => 'Re-seated and secured connections, ensured proper routing, and verified wireless detection if applicable'],
                    'avr_ups_battery' => ['label' => 'AVR / UPS Battery', 'instruction' => 'Tested functionality; ensured stable connection'],
                    'ports' => ['label' => 'Ports (USB/HDMI/LAN)', 'instruction' => 'Tested ports; ensured firm connections'],
                ],
            ],
            [
                'title' => 'B. System Optimization and Performance Improvement',
                'items' => [
                    'boot_performance' => ['label' => 'Boot Performance', 'instruction' => 'Optimized startup programs'],
                    'cpu_memory' => ['label' => 'CPU / Memory', 'instruction' => 'Closed/disabled unnecessary processes'],
                    'disk_health' => ['label' => 'Disk Health and Storage', 'instruction' => 'Performed cleanup and optimization'],
                ],
            ],
            [
                'title' => 'C. System Updates and Stability',
                'items' => [
                    'os_updates' => ['label' => 'OS Updates', 'instruction' => 'Installed latest updates and patches'],
                    'drivers' => ['label' => 'Drivers', 'instruction' => 'Updated critical drivers'],
                    'applications' => ['label' => 'Applications', 'instruction' => 'Removed unauthorized apps; verified functionality'],
                ],
            ],
            [
                'title' => 'D. Security Hardening and Backup',
                'items' => [
                    'antivirus' => ['label' => 'Antivirus', 'instruction' => 'Updated and performed scan'],
                    'firewall' => ['label' => 'Firewall', 'instruction' => 'Enabled and verified configuration'],
                    'backup' => ['label' => 'Backup', 'instruction' => 'Verified recent backup'],
                ],
            ],
        ],
    ],
    'laptop' => [
        'label' => 'Laptop',
        'sections' => [
            [
                'title' => 'A. Hardware Cleaning, Inspection and Preservation Activities',
                'items' => [
                    'screen' => ['label' => 'Screen', 'instruction' => 'Adjusted brightness/position'],
                    'keyboard' => ['label' => 'Keyboard', 'instruction' => 'Ensured proper responsiveness'],
                    'touchpad' => ['label' => 'Touchpad', 'instruction' => 'Ensured smooth tracking'],
                    'cooling_vent' => ['label' => 'Cooling Vent', 'instruction' => 'Ensured proper airflow and ventilation'],
                    'ports' => ['label' => 'Ports (Charging/USB/HDMI/Audio, etc.)', 'instruction' => 'Tested ports; ensured firm connections and functionality'],
                    'battery' => ['label' => 'Battery', 'instruction' => 'Checked health, calibrated if needed, and inspected for damage'],
                    'audio_devices' => ['label' => 'Audio Devices (Speaker/Mic)', 'instruction' => 'Tested audio input and microphone; ensured proper function'],
                ],
            ],
            [
                'title' => 'B. System Optimization and Performance Improvement',
                'items' => [
                    'boot_performance' => ['label' => 'Boot Performance', 'instruction' => 'Optimized startup programs'],
                    'cpu_memory' => ['label' => 'CPU / Memory', 'instruction' => 'Closed/disabled unnecessary processes'],
                    'disk_health' => ['label' => 'Disk Health and Storage', 'instruction' => 'Performed cleanup and optimization'],
                ],
            ],
            [
                'title' => 'C. System Updates and Stability',
                'items' => [
                    'os_updates' => ['label' => 'OS Updates', 'instruction' => 'Installed latest updates and patches'],
                    'drivers' => ['label' => 'Drivers', 'instruction' => 'Updated critical drivers'],
                    'applications' => ['label' => 'Applications', 'instruction' => 'Removed unauthorized apps; verified functionality'],
                ],
            ],
            [
                'title' => 'D. Security Hardening and Backup',
                'items' => [
                    'antivirus' => ['label' => 'Antivirus', 'instruction' => 'Updated and performed scan'],
                    'firewall' => ['label' => 'Firewall', 'instruction' => 'Enabled and verified configuration'],
                    'backup' => ['label' => 'Backup', 'instruction' => 'Verified recent backup'],
                ],
            ],
        ],
    ],
    'printer-scanner' => [
        'label' => 'Printer & Scanner',
        'sections' => [
            [
                'title' => 'A. Hardware Cleaning and Inspection',
                'items' => [
                    'power_startup' => ['label' => 'Power & Startup', 'instruction' => 'Turned on printer; checked proper startup with no errors or unusual noise'],
                    'control_panel' => ['label' => 'Control Panel', 'instruction' => 'Checked screen/buttons are responsive'],
                    'ink_toner' => ['label' => 'Ink/Toner & Cartridge', 'instruction' => 'Verified levels, proper installation, and no leaks/issues'],
                    'paper_feed' => ['label' => 'Paper Feed', 'instruction' => 'Checked paper tray, smooth feeding, and no paper jams'],
                    'print_head' => ['label' => 'Print Head and Nozzle', 'instruction' => 'Performed print nozzle cleaning and print head alignment'],
                ],
            ],
            [
                'title' => 'B. Print Function and Document Handling',
                'items' => [
                    'print_scan_copy' => ['label' => 'Print/Scan/Copy', 'instruction' => 'Printed a test page and tested scan/copy functions for clear, correct, legible output'],
                    'print_quality' => ['label' => 'Print Quality', 'instruction' => 'Checked if output is clear and readable'],
                ],
            ],
            [
                'title' => 'C. Connectivity and System Updates',
                'items' => [
                    'connection' => ['label' => 'Connection', 'instruction' => 'Checked USB/Wi-Fi/network connectivity and print response'],
                    'firmware_drivers' => ['label' => 'Firmware & Drivers', 'instruction' => 'Checked/updated printer firmware and drivers'],
                ],
            ],
        ],
    ],
];
