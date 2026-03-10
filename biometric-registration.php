<?php
$employees = getAllEmployees();
?>

<div class="page-header">
    <h1><i class="fas fa-fingerprint"></i> Biometric Registration</h1>
    <p>Register employees with face capture and fingerprint authentication</p>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-user-plus"></i> Register with Biometrics</h5>
            </div>
            <div class="card-body">
                <form id="biometricForm" method="POST">
                    <input type="hidden" name="action" value="add_employee">
                    
                    <h6 class="mb-3"><i class="fas fa-user"></i> Personal Information</h6>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">First Name *</label>
                            <input type="text" class="form-control" name="first_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last Name *</label>
                            <input type="text" class="form-control" name="last_name" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone *</label>
                            <input type="tel" class="form-control" name="phone" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Position *</label>
                            <input type="text" class="form-control" name="position" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Hourly Rate ($) *</label>
                            <input type="number" class="form-control" name="hourly_rate" step="0.01" required>
                        </div>
                    </div>

                    <hr>
                    <h6 class="mb-3"><i class="fas fa-camera"></i> Biometric Capture</h6>

                    <!-- Progress -->
                    <div class="mb-3">
                        <label>Capture Progress</label>
                        <div class="progress">
                            <div class="progress-bar" id="progressBar" style="width: 0%"></div>
                        </div>
                        <small class="text-muted" id="progressText">0% Complete</small>
                    </div>

                    <!-- Status -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="biometric-status pending" id="faceStatus">
                                <i class="fas fa-hourglass-half"></i>
                                <div>
                                    <strong>Face Capture</strong>
                                    <p style="margin: 0; font-size: 0.85rem;">Pending</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="biometric-status pending" id="fingerprintStatus">
                                <i class="fas fa-hourglass-half"></i>
                                <div>
                                    <strong>Fingerprint Scan</strong>
                                    <p style="margin: 0; font-size: 0.85rem;">Pending</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Face Capture -->
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-camera"></i> Face Capture</label>
                        <div id="videoContainer">
                            <video id="video" playsinline autoplay muted></video>
                        </div>
                        <button type="button" class="btn btn-success w-100" id="captureFaceBtn">
                            <i class="fas fa-camera"></i> Capture Face
                        </button>
                        <canvas id="faceCanvas" width="640" height="480"></canvas>
                        <div id="faceMessage" class="mt-2"></div>
                        <input type="hidden" name="face_image" id="faceImageInput">
                    </div>

                    <!-- Fingerprint Capture -->
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-fingerprint"></i> Fingerprint Scan</label>
                        <div class="text-center">
                            <div class="file-input-wrapper">
                                <input type="file" accept="image/*" id="fingerprintInput">
                                <label for="fingerprintInput" class="file-input-label">
                                    <i class="fas fa-upload"></i> Upload Fingerprint
                                </label>
                            </div>
                        </div>
                        <img id="fingerprintPreview" src="" alt="Fingerprint" class="mt-3" style="display: none;">
                        <div id="fingerprintMessage" class="mt-2"></div>
                        <input type="hidden" name="fingerprint_image" id="fingerprintImageInput">
                    </div>

                    <hr>
                    <button type="submit" class="btn btn-primary btn-lg w-100" id="submitBtn" disabled>
                        <i class="fas fa-check-circle"></i> Register with Biometrics
                    </button>
                    <p class="text-muted mt-2 text-center">
                        <i class="fas fa-lock"></i> Both face and fingerprint must be captured
                    </p>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-list"></i> Registered (Biometrics)</h5>
            </div>
            <div class="card-body" style="max-height: 500px; overflow-y: auto;">
                <?php foreach ($employees as $emp): ?>
                    <div style="padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; margin-bottom: 10px; background: rgba(102, 126, 234, 0.05);">
                        <h6 style="margin: 0;"><?php echo $emp['first_name'] . ' ' . $emp['last_name']; ?></h6>
                        <small class="text-muted"><?php echo $emp['position']; ?></small>
                        <div style="margin-top: 8px;">
                            <?php if ($emp['face_data'] && $emp['fingerprint_data']): ?>
                                <span class="badge bg-success"><i class="fas fa-check-circle"></i> Complete</span>
                            <?php else: ?>
                                <span class="badge bg-warning"><i class="fas fa-clock"></i> Incomplete</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script>
    const state = {
        faceCaptured: false,
        fingerprintCaptured: false,
        faceData: null,
        fingerprintData: null
    };

    const video = document.getElementById('video');
    const canvas = document.getElementById('faceCanvas');
    const captureFaceBtn = document.getElementById('captureFaceBtn');
    const faceMessage = document.getElementById('faceMessage');
    const faceStatus = document.getElementById('faceStatus');
    const faceImageInput = document.getElementById('faceImageInput');

    const fingerprintInput = document.getElementById('fingerprintInput');
    const fingerprintPreview = document.getElementById('fingerprintPreview');
    const fingerprintMessage = document.getElementById('fingerprintMessage');
    const fingerprintStatus = document.getElementById('fingerprintStatus');
    const fingerprintImageInput = document.getElementById('fingerprintImageInput');

    const progressBar = document.getElementById('progressBar');
    const progressText = document.getElementById('progressText');
    const submitBtn = document.getElementById('submitBtn');

    // Initialize Camera
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } })
        .then(stream => {
            video.srcObject = stream;
        })
        .catch(err => {
            console.error("Camera error:", err);
            showMessage(faceMessage, '<i class="fas fa-exclamation-circle"></i> Camera access denied', 'danger');
        });

    // Capture Face
    captureFaceBtn.addEventListener('click', () => {
        const context = canvas.getContext('2d');
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        state.faceData = canvas.toDataURL('image/jpeg');
        state.faceCaptured = true;
        faceImageInput.value = state.faceData;
        
        updateFaceStatus();
        updateProgress();
        showMessage(faceMessage, '<i class="fas fa-check-circle"></i> Face captured!', 'success');
    });

    // Upload Fingerprint
    fingerprintInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = (ev) => {
                state.fingerprintData = ev.target.result;
                state.fingerprintCaptured = true;
                fingerprintImageInput.value = state.fingerprintData;
                
                fingerprintPreview.src = state.fingerprintData;
                fingerprintPreview.style.display = 'block';
                
                updateFingerprintStatus();
                updateProgress();
                showMessage(fingerprintMessage, '<i class="fas fa-check-circle"></i> Fingerprint uploaded!', 'success');
            };
            reader.readAsDataURL(file);
        }
    });

    function updateFaceStatus() {
        if (state.faceCaptured) {
            faceStatus.classList.remove('pending');
            faceStatus.classList.add('completed');
            faceStatus.innerHTML = '<i class="fas fa-check-circle"></i><div><strong>Face Capture</strong><p style="margin: 0; font-size: 0.85rem;">Completed</p></div>';
        }
    }

    function updateFingerprintStatus() {
        if (state.fingerprintCaptured) {
            fingerprintStatus.classList.remove('pending');
            fingerprintStatus.classList.add('completed');
            fingerprintStatus.innerHTML = '<i class="fas fa-check-circle"></i><div><strong>Fingerprint Scan</strong><p style="margin: 0; font-size: 0.85rem;">Completed</p></div>';
        }
    }

    function updateProgress() {
        let progress = 0;
        if (state.faceCaptured) progress += 50;
        if (state.fingerprintCaptured) progress += 50;
        
        progressBar.style.width = progress + '%';
        progressText.textContent = progress + '% Complete';
        
        if (progress === 100) {
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
        } else {
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.5';
        }
    }

    function showMessage(element, message, type) {
        const alert = document.createElement('div');
        alert.className = `alert alert-${type}`;
        alert.innerHTML = message;
        alert.style.marginTop = '10px';
        element.appendChild(alert);
        setTimeout(() => alert.remove(), 3000);
    }

    document.getElementById('biometricForm').addEventListener('submit', (e) => {
        if (!state.faceCaptured || !state.fingerprintCaptured) {
            e.preventDefault();
            alert('Please complete both face and fingerprint capture!');
        }
    });
</script>