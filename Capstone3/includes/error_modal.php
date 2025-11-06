<?php
/**
 * Reusable Error Modal Component
 * Usage: include this file and call showErrorModal($error, $title) or showSuccessModal($message, $title)
 */

if (!function_exists('showErrorModal')) {
    function showErrorModal($error, $title = 'Error') {
        ?>
        <!-- Error Modal -->
        <div class="modal fade" id="errorModal" tabindex="-1" aria-labelledby="errorModalLabel" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="background: linear-gradient(135deg, #0b2239 0%, #1a3a5c 50%, #0b2239 100%); color: #ffffff; border: 1px solid rgba(255,255,255,0.1);">
                    <div class="modal-header" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                        <h5 class="modal-title" id="errorModalLabel">
                            <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
                            <?php echo escapeHtml($title); ?>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center">
                            <i class="bi bi-x-circle-fill text-danger display-4 mb-3"></i>
                            <p class="mb-0"><?php echo escapeHtml($error); ?></p>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid rgba(255,255,255,0.1);">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var errorModal = new bootstrap.Modal(document.getElementById('errorModal'));
                errorModal.show();
            });
        </script>
        <?php
    }
}

if (!function_exists('showSuccessModal')) {
    function showSuccessModal($message, $title = 'Success') {
        ?>
        <!-- Success Modal -->
        <div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="background: linear-gradient(135deg, #0b2239 0%, #1a3a5c 50%, #0b2239 100%); color: #ffffff; border: 1px solid rgba(255,255,255,0.1);">
                    <div class="modal-header" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                        <h5 class="modal-title" id="successModalLabel">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <?php echo escapeHtml($title); ?>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center">
                            <i class="bi bi-check-circle-fill text-success display-4 mb-3"></i>
                            <p class="mb-0"><?php echo escapeHtml($message); ?></p>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid rgba(255,255,255,0.1);">
                        <button type="button" class="btn btn-success" data-bs-dismiss="modal">OK</button>
                    </div>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var successModal = new bootstrap.Modal(document.getElementById('successModal'));
                successModal.show();
            });
        </script>
        <?php
    }
}

if (!function_exists('showWarningModal')) {
    function showWarningModal($message, $title = 'Warning') {
        ?>
        <!-- Warning Modal -->
        <div class="modal fade" id="warningModal" tabindex="-1" aria-labelledby="warningModalLabel" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="background: linear-gradient(135deg, #0b2239 0%, #1a3a5c 50%, #0b2239 100%); color: #ffffff; border: 1px solid rgba(255,255,255,0.1);">
                    <div class="modal-header" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                        <h5 class="modal-title" id="warningModalLabel">
                            <i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>
                            <?php echo escapeHtml($title); ?>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center">
                            <i class="bi bi-exclamation-triangle-fill text-warning display-4 mb-3"></i>
                            <p class="mb-0"><?php echo escapeHtml($message); ?></p>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid rgba(255,255,255,0.1);">
                        <button type="button" class="btn btn-warning" data-bs-dismiss="modal">OK</button>
                    </div>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var warningModal = new bootstrap.Modal(document.getElementById('warningModal'));
                warningModal.show();
            });
        </script>
        <?php
    }
}

if (!function_exists('getErrorModalHTML')) {
    function getErrorModalHTML($error, $title = 'Error', $id = 'errorModal') {
        $errorEscaped = escapeHtml($error);
        $titleEscaped = escapeHtml($title);
        return <<<HTML
        <!-- Error Modal -->
        <div class="modal fade" id="{$id}" tabindex="-1" aria-labelledby="{$id}Label" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="background: linear-gradient(135deg, #0b2239 0%, #1a3a5c 50%, #0b2239 100%); color: #ffffff; border: 1px solid rgba(255,255,255,0.1);">
                    <div class="modal-header" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                        <h5 class="modal-title" id="{$id}Label">
                            <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
                            {$titleEscaped}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center">
                            <i class="bi bi-x-circle-fill text-danger display-4 mb-3"></i>
                            <p class="mb-0">{$errorEscaped}</p>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid rgba(255,255,255,0.1);">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
HTML;
    }
}
?>
