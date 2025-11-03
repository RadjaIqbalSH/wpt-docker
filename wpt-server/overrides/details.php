<?php

// Copyright 2020 Catchpoint Systems Inc.
// Use of this source code is governed by the Polyform Shield 1.0.0 license that can be
// found in the LICENSE.md file.
include 'common.inc';
require_once INCLUDES_PATH . '/object_detail.inc';
require_once INCLUDES_PATH . '/page_data.inc';
require_once INCLUDES_PATH . '/waterfall.inc';

// Prevent the details page from running out of control.
set_time_limit(30);

require_once INCLUDES_PATH . '/include/TestInfo.php';
require_once INCLUDES_PATH . '/include/TestResults.php';
require_once INCLUDES_PATH . '/include/TestRunResults.php';
require_once INCLUDES_PATH . '/include/RunResultHtmlTable.php';
require_once INCLUDES_PATH . '/include/WaterfallViewHtmlSnippet.php';
require_once INCLUDES_PATH . '/include/ConnectionViewHtmlSnippet.php';
require_once INCLUDES_PATH . '/include/RequestDetailsHtmlSnippet.php';
require_once INCLUDES_PATH . '/include/RequestHeadersHtmlSnippet.php';
require_once INCLUDES_PATH . '/include/AccordionHtmlHelper.php';

$testInfo = TestInfo::fromFiles($testPath);
$testResults = TestResults::fromFiles($testInfo);
$testRunResults = TestRunResults::fromFiles($testInfo, $run, $cached, null);
$data = loadPageRunData($testPath, $run, $cached, $test['testinfo']);
$pageData = loadAllPageData($testPath);
$isMultistep = $testRunResults->countSteps() > 1;

$page_keywords = array('Performance Test', 'Details', 'WebPageTest', 'Website Speed Test', 'Page Speed');
$page_description = "Website performance test details$testLabel";

function createForm($formName, $btnText, $id, $owner, $secret)
{
    echo "<form name='$formName' id='$formName' action='/runtest.php?test=$id' method='POST' enctype='multipart/form-data'>";
    echo "\n<input type=\"hidden\" name=\"resubmit\" value=\"$id\">\n";
    echo '<input type="hidden" name="vo" value="' . htmlspecialchars($owner) . "\">\n";
    if (strlen($secret)) {
        $hashStr = $secret;
        $hashStr .= $_SERVER['HTTP_USER_AGENT'];
        $hashStr .= $owner;

        $now = gmdate('c');
        echo "<input type=\"hidden\" name=\"vd\" value=\"$now\">\n";
        $hashStr .= $now;

        $hmac = sha1($hashStr);
        echo "<input type=\"hidden\" name=\"vh\" value=\"$hmac\">\n";
    }
    echo "<input type=\"submit\" value=\"$btnText\">";
    echo "\n</form>\n";
}

?>
<!DOCTYPE html>
<html lang="en-us">

<head>
    <title><?php echo "$page_title - WebPageTest Details"; ?></title>
    <script>
        document.documentElement.classList.add('has-js');
    </script>

    <?php include('head.inc'); ?>
</head>

<body class="result result-details">
    <?php
    $tab = 'Test Result';
    $subtab = 'Details';
    include 'header.inc';
    ?>

    <div class="results_main_contain">
        <div class="results_main">
            <div class="results_and_command">
                <div class="results_header">
                    <h2>Requests Details</h2>
                    <p>Use this page to explore the metric timings and request waterfall for any run of your test.</p>
                </div>
            </div>

            <div id="result" class="results_body">
                <?php
                echo '<h3 class="hed_sub">Page Performance Metrics <em>(Run ' . $run . ($cached ? ', Repeat View' : '') . ')</em></h3>';

                $hasRepeats = GetMedianRun($pageData, 1, $median_metric);
                if ($testResults->countRuns() > 1 || $hasRepeats) {
                    $runs = $testResults->countRuns() + 1;

                    $useFriendlyUrls = !isset($_REQUEST['end']) && FRIENDLY_URLS;
                    $endParams = isset($_REQUEST['end']) ? ("end=" . $_REQUEST['end']) : "";

                    echo '<p>View run details: ';
                    for ($i = 1; $i < $runs; $i++) {
                        $menuUrlGenerator = UrlGenerator::create($useFriendlyUrls, "", $id, $i, false);

                        $link = $menuUrlGenerator->resultPage("details", $endParams);
                        if ($hasRepeats) {
                            $menuUrlGeneratorCached = UrlGenerator::create($useFriendlyUrls, "", $id, $i, true);
                            $linkCACHED = $menuUrlGeneratorCached->resultPage("details", $endParams);
                        }

                        echo "<a href=\"$link\"" . ($run === $i && !$cached ? ' aria-current="page"' : '') . ">Run $i</a>";
                        if ($linkCACHED) {
                            echo " <a href=\"$linkCACHED\"" . ($run === $i && $cached ? ' aria-current="page"' : '') . ">(Repeat View)</a>";
                        }

                        if ($i + 1 < $runs) {
                            echo ", ";
                        }
                    }
                    echo '</p>';
                }
                ?>

                <?php
                $htmlTable = new RunResultHtmlTable($testInfo, $testRunResults);
                $htmlTable->renderTable();
                ?>

                <?php
                if ($isMultistep) {
                    $rows = $testRunResults->countSteps() + 1;
                    echo "<div id='quicklinks_table_hed'><h3 class='hed_sub'>Explore Individual Steps</h3><p>Views support a single step at a time. Jump down to this run’s waterfall, connection view, and request details per step:</p></div><div id='quicklinks_table_contain' class='prettytable'><table class='pretty details' id='quicklinks_table'>\n";
                    for ($i = 1; $i <= $testRunResults->countSteps(); $i++) {
                        $stepResult = $testRunResults->getStepResult($i);
                        $urlGenerator = $stepResult->createUrlGenerator("", false);
                        $stepSuffix = "step" . $i;
                        $class = $i % 2 == 0 ? " class='even'" : "";
                        echo "<tr$class>\n";
                        echo "<th>" . $stepResult->readableIdentifier() . "</th>";
                        echo "<td><a href='#waterfall_view_$stepSuffix'>Waterfall View</a></td>";
                        echo "<td><a href='#connection_view_$stepSuffix'>Connection View</a></td>";
                        echo "<td><a href='#request_details_$stepSuffix'>Request Details</a></td>";
                        echo "<td><a href='#request_headers_$stepSuffix'>Request Headers</a></td>";
                        echo "<td><a href='" . $urlGenerator->stepDetailPage("customWaterfall", "width=930") . "'>Customize Waterfall</a></td>";
                        echo "<td><a href='" . $urlGenerator->stepDetailPage("pageimages") . "'>All Images</a></td>";
                        echo "<td><a href='" . $urlGenerator->stepDetailPage("http2_dependencies") . "'>HTTP/2 Dependency Graph</a></td>";
                        echo "</tr>";
                    }
                    echo "</table></div>\n";
                    $accordionHelper = new AccordionHtmlHelper($testRunResults);
                }
                ?>

                <div>
                    <h3 class="hed_sub" name="waterfall_view">Waterfall View</h3>
                    <?php
                    if ($isMultistep) {
                        echo $accordionHelper->createAccordion("waterfall_view", "waterfall");
                    } else {
                        $waterfallSnippet = new WaterfallViewHtmlSnippet($testInfo, $testRunResults->getStepResult(1));
                        $wfHtml = $waterfallSnippet->create();
                        if (!isset($wfHtml) || trim($wfHtml) === '') {
                            // Fallback: render static waterfall image directly if snippet failed
                            $step = 1;
                            $cachedFlag = $cached ? 1 : 0;
                            echo "<div class=\"waterfall-container\">";
                            echo "<img class=\"waterfall-image\" alt=\"Waterfall\" id=\"waterfall_step$step\" src=\"/waterfall.php?test=$id&run=$run&cached=$cachedFlag&step=$step\">";
                            echo "</div>";
                        } else {
                            echo $wfHtml;
                        }
                    }
                    ?>

                    <h3 class="hed_sub" name="connection_view">Connection View</h3>
                    <?php
                    if ($isMultistep) {
                        echo $accordionHelper->createAccordion("connection_view", "connection");
                    } else {
                        $waterfallSnippet = new ConnectionViewHtmlSnippet($testInfo, $testRunResults->getStepResult(1));
                        echo $waterfallSnippet->create();
                    }
                    ?>
                </div>

                <h3 class="hed_sub" name="request_details_view">Request Details</h3>
                <?php
                if ($isMultistep) {
                    echo $accordionHelper->createAccordion("request_details", "requestDetails", "initDetailsTable");
                } else {
                    $useLinks = !GetSetting('nolinks');
                    $requestDetailsSnippet = new RequestDetailsHtmlSnippet($testInfo, $testRunResults->getStepResult(1), $useLinks);
                    echo $requestDetailsSnippet->create();
                }
                ?>


                <?php
                echo '';
                if (isset($test) && is_array($test) && isset($test['testinfo']['testerDNS'])) {
                    echo "<p>Test Machine DNS Server(s): {$test['testinfo']['testerDNS']}</p>\n";
                }

                if ($isMultistep) {
                    echo "<h3 class=\"hed_sub\" name=\"request_headers_view\" class='center'>Request Headers</h3>\n";
                    echo $accordionHelper->createAccordion("request_headers", "requestHeaders", "initHeaderRequestExpander");
                } else {
                    $requestHeadersSnippet = new RequestHeadersHtmlSnippet($testRunResults->getStepResult(1), $useLinks);
                    $snippet = $requestHeadersSnippet->create();
                    if ($snippet) {
                        echo '<div id="headers">';
                        echo '<h3 class="hed_sub">Request Headers</h3>';
                        echo $snippet;
                        echo '</div>';
                    }
                }
                ?>
            </div>
        </div>

    </div>
    <?php include('footer.inc'); ?>

    </div>
    </div>

    <?php if (!$request_context->isReadOnly()): ?>

    <div id="requestBlockingSettings" class="inactive">
        <?php
        if (
            !$headless && gz_is_file("$testPath/testinfo.json")
            && !array_key_exists('published', $test['testinfo'])
            && ($isOwner || !$test['testinfo']['sensitive'])
            && (!isset($test['testinfo']['type']) || !strlen($test['testinfo']['type']))
        ) {
            // load the secret key (if there is one)
            $secret = GetServerSecret();
            if (!isset($secret)) {
                $secret = '';
            }
            createForm('requestBlockingForm', 'Run with Blocked', $id, $owner, $secret);
        }
        ?>
    </div>

    <?php endif; ?>
