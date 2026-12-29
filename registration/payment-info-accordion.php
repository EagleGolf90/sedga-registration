                                        <?php
                                        require_once '../includes/zeffy.php';

                                        $paymentRequired = zeffy_form_url() === '';
                                        $showZeffyOptions = !$paymentRequired && empty($showLegacyPayment);
                                        $requiredAttr = $paymentRequired ? 'required' : '';
                                        $requiredMark = $paymentRequired ? '*' : '';
                                        ?>
                                        <!-- Payment Information Accordion Item -->
                                        <div class="accordion-item" id="paymentInfoItem" data-required="<?php echo $paymentRequired ? 'true' : 'false'; ?>" data-zeffy="<?php echo $showZeffyOptions ? 'true' : 'false'; ?>">
                                            <h2 class="accordion-header" id="paymentInfoHeading">
                                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#paymentInfoCollapse" aria-expanded="false" aria-controls="paymentInfoCollapse">
                                                    <i class="fas fa-credit-card me-2 text-info"></i>
                                                    <strong>Payment Information</strong>
                                                    <span class="ms-2 text-muted">(<?php echo $paymentRequired || $showZeffyOptions ? 'Required Fields *' : 'Optional'; ?>)</span>
                                                </button>
                                            </h2>
                                            <div id="paymentInfoCollapse" class="accordion-collapse collapse" aria-labelledby="paymentInfoHeading" data-bs-parent="#registrationAccordion">
                                                <div class="accordion-body">
                                                    <?php if ($showZeffyOptions) { ?>
                                                    <fieldset>
                                                        <legend class="fs-6">Choose a payment option *</legend>
                                                        <div class="form-check mb-2">
                                                            <input class="form-check-input" type="radio" name="paymentTiming" id="paymentTimingNow" value="now" required>
                                                            <label class="form-check-label" for="paymentTimingNow">Pay now through Zeffy</label>
                                                        </div>
                                                        <div class="form-check mb-2">
                                                            <input class="form-check-input" type="radio" name="paymentTiming" id="paymentTimingLater" value="later" required>
                                                            <label class="form-check-label" for="paymentTimingLater">Register now and pay later</label>
                                                        </div>
                                                        <p class="small text-muted mb-0">Your registration is saved when you confirm. A Zeffy payment link will also be included in your confirmation email.</p>
                                                    </fieldset>
                                                    <?php } ?>
                                                    <div<?php echo $showZeffyOptions ? ' class="d-none"' : ''; ?>>
                                                    <div class="row">
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label">
                                                                <i class="fas fa-paper-plane me-1"></i>Send Payment Type <?php echo $requiredMark; ?>
                                                            </label>
                                                            <select class="form-select" id="sendPayment" <?php echo $requiredAttr; ?>>
                                                                <option value="">Select Send Payment Type</option>
                                                                <?php
                                                                $paymentType = 'SendPayment';
                                                                include '../includes/payment-type-inc.php';
                                                                ?>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label for="sendUsername" class="form-label">
                                                                <i class="fas fa-wallet me-1"></i>Send UserName <?php echo $requiredMark; ?>
                                                            </label>
                                                            <input type="text" class="form-control" id="sendUsername" placeholder="Enter sender username" <?php echo $requiredAttr; ?>>
                                                        </div>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label">
                                                                <i class="fas fa-download me-1"></i>Receive Payment Type <?php echo $requiredMark; ?>
                                                            </label>
                                                            <select class="form-select" id="receivePayment" <?php echo $requiredAttr; ?>>
                                                                <option value="">Select Receive Payment Type</option>
                                                                <?php
                                                                $paymentType = 'ReceivePayment';
                                                                include '../includes/payment-type-inc.php';
                                                                ?>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label for="receiveUsername" class="form-label">
                                                                <i class="fas fa-user-arrow-down me-1"></i>Receive UserName <?php echo $requiredMark; ?>
                                                            </label>
                                                            <div class="input-group">
                                                                <input type="text" class="form-control" id="receiveUsername" placeholder="Enter receiver username" <?php echo $requiredAttr; ?>>
                                                                <button class="btn btn-outline-secondary" type="button" id="copyUsernameBtn" onclick="copyUsername()" title="Copy from Send UserName">
                                                                    <i class="fas fa-copy"></i>
                                                                </button>
                                                            </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
