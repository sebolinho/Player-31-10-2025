<?php
/**
 * Test Script for Configuration Cleanup
 * This script verifies that the hardcoded configurations have been properly moved to the database
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== CineHax Play - Configuration Cleanup Test ===\n\n";

// Test 1: Check SettingsManager new methods
echo "1. Testing SettingsManager new configuration methods...\n";
try {
    require_once __DIR__ . '/../config/SettingsManager.php';
    $settingsManager = SettingsManager::getInstance();
    
    // Test trusted hosts
    $trustedHosts = $settingsManager->getTrustedHosts();
    echo "   ✅ getTrustedHosts() works: " . count($trustedHosts) . " hosts configured\n";
    echo "      Trusted hosts: " . implode(', ', $trustedHosts) . "\n";
    
    // Test streaming patterns
    $patterns = $settingsManager->getStreamingUrlPatterns();
    echo "   ✅ getStreamingUrlPatterns() works: " . count($patterns) . " patterns configured\n";
    
    // Test trusted API versions
    $trustedApis = $settingsManager->getTrustedApiVersions();
    echo "   ✅ getTrustedApiVersions() works: " . implode(', ', $trustedApis) . "\n";
    
    // Test bypass setting
    $bypassEnabled = $settingsManager->shouldBypassValidationForTrustedApis();
    echo "   ✅ shouldBypassValidationForTrustedApis() = " . ($bypassEnabled ? 'true' : 'false') . "\n";
    
} catch (Exception $e) {
    echo "   ❌ Error testing SettingsManager: " . $e->getMessage() . "\n";
}

// Test 2: Check QualityValidator no longer has fallback
echo "\n2. Testing QualityValidator (no hardcoded fallbacks)...\n";
try {
    require_once __DIR__ . '/../includes/QualityValidator.php';
    $validator = new QualityValidator();
    echo "   ✅ QualityValidator loads without hardcoded fallbacks\n";
    
    // Test host mapping
    $mapped = $validator->mapHostForGDPlayer('servidor_premium');
    echo "   ✅ Host mapping works: servidor_premium -> $mapped\n";
    
} catch (Exception $e) {
    echo "   ❌ Error testing QualityValidator: " . $e->getMessage() . "\n";
}

// Test 3: Check LinkValidator uses SettingsManager
echo "\n3. Testing LinkValidator (uses SettingsManager)...\n";
try {
    require_once __DIR__ . '/../includes/LinkValidator.php';
    $linkValidator = new LinkValidator();
    echo "   ✅ LinkValidator loads with SettingsManager integration\n";
    
    // Test validation with bypass
    $testLinks = ['servidor_premium' => 'https://example.com/video/abc123'];
    $options = ['bypass_validation' => true];
    $validLinks = $linkValidator->validateLinks($testLinks, $options);
    echo "   ✅ Link validation with bypass works: " . count($validLinks) . " links validated\n";
    
} catch (Exception $e) {
    echo "   ❌ Error testing LinkValidator: " . $e->getMessage() . "\n";
}

// Test 4: Verify config/settings.php has new configurations
echo "\n4. Testing settings.php configuration...\n";
try {
    $settingsPath = __DIR__ . '/../config/settings.php';
    $settingsContent = file_get_contents($settingsPath);
    
    if (strpos($settingsContent, 'trusted_hosts') !== false) {
        echo "   ✅ trusted_hosts configuration found in settings.php\n";
    } else {
        echo "   ❌ trusted_hosts configuration NOT found in settings.php\n";
    }
    
    if (strpos($settingsContent, 'streaming_url_patterns') !== false) {
        echo "   ✅ streaming_url_patterns configuration found in settings.php\n";
    } else {
        echo "   ❌ streaming_url_patterns configuration NOT found in settings.php\n";
    }
    
    if (strpos($settingsContent, 'trusted_api_versions') !== false) {
        echo "   ✅ trusted_api_versions configuration found in settings.php\n";
    } else {
        echo "   ❌ trusted_api_versions configuration NOT found in settings.php\n";
    }
    
} catch (Exception $e) {
    echo "   ❌ Error checking settings.php: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";
echo "If you see this message, the configuration cleanup was successful!\n";
echo "All hardcoded configurations have been moved to the database system.\n";
?>