<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ServeNet Zone Admin Login</title>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      font-family: 'DM Sans', sans-serif;
      background: #0f1729;
      color: #e8edf8;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 16px;
    }
    .box {
      width: 100%;
      max-width: 400px;
      background: #162040;
      border: 1px solid rgba(255,255,255,0.07);
      border-radius: 16px;
      padding: 36px;
    }
    .logo { text-align: center; margin-bottom: 24px; }
    .logo-icon {
      width: 52px; height: 52px;
      background: linear-gradient(135deg, #10b981, #059669);
      border-radius: 14px;
      display: flex; align-items: center; justify-content: center;
      font-size: 22px; margin: 0 auto 10px;
    }
    .logo-text { font-family: 'Instrument Serif', serif; font-size: 24px; }
    .logo-sub { font-size: 11px; color: #8896b3; margin-top: 3px; }
    .role-chip {
      display: inline-flex; align-items: center; gap: 5px;
      font-size: 10px; font-weight: 700; letter-spacing: 0.7px;
      text-transform: uppercase;
      color: #34d399;
      background: rgba(16,185,129,0.12);
      border: 1px solid rgba(16,185,129,0.28);
      padding: 4px 10px; border-radius: 20px;
      margin-bottom: 12px;
    }
    .title { font-size: 16px; font-weight: 600; margin-bottom: 4px; }
    .subtitle { font-size: 12px; color: #8896b3; margin-bottom: 24px; }
    .fg { display: flex; flex-direction: column; gap: 5px; margin-bottom: 16px; }
    .fg-last { margin-bottom: 8px; }
    label { font-size: 10.5px; font-weight: 600; color: #8896b3; text-transform: uppercase; letter-spacing: 0.5px; }
    input {
      background: rgba(255,255,255,0.05);
      border: 1px solid rgba(255,255,255,0.07);
      border-radius: 8px;
      padding: 10px 12px;
      color: #e8edf8; font-size: 13px;
      font-family: 'DM Sans', sans-serif;
      outline: none; width: 100%;
    }
    input:focus { border-color: #10b981; }
    .forgot-row { display: flex; justify-content: flex-end; margin-bottom: 18px; }
    .forgot-row a { font-size: 11.5px; color: #34d399; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
    .btn {
      width: 100%; padding: 11px;
      background: #10b981; color: #fff;
      border: none; border-radius: 8px;
      font-size: 13px; font-weight: 600;
      cursor: pointer; font-family: 'DM Sans', sans-serif;
    }
    .btn:hover { background: #34d399; color: #0f1729; }
    .error {
      background: rgba(248,113,113,0.1);
      border: 1px solid rgba(248,113,113,0.3);
      color: #f87171; border-radius: 8px;
      padding: 10px 14px; font-size: 12px;
      margin-bottom: 16px; display: flex; align-items: center; gap: 8px;
    }
    .success {
      background: rgba(16,185,129,0.1);
      border: 1px solid rgba(16,185,129,0.3);
      color: #34d399; border-radius: 8px;
      padding: 10px 14px; font-size: 12px;
      margin-bottom: 16px; display: flex; align-items: center; gap: 8px;
    }
  </style>
</head>
<body>
<div class="box">
  <div class="logo">
    <div class="logo-icon">📍</div>
    <div class="logo-text">ServeNet</div>
    <div class="logo-sub">Member Association</div>
  </div>

  <div class="role-chip"><i class="fas fa-map-pin"></i> Zone Admin Portal</div>
  <div class="title">Zone Admin Login</div>
  <div class="subtitle">Sign in to manage your assigned Zone</div>

  @if(session('status'))
    <div class="success"><i class="fas fa-check-circle"></i> {{ session('status') }}</div>
  @endif

  @if($errors->any())
    <div class="error"><i class="fas fa-times-circle"></i> {{ $errors->first() }}</div>
  @endif

  <form method="POST" action="{{ route('zone-admin.login.post') }}">
    @csrf
    <div class="fg">
      <label>Email Address</label>
      <input type="email" name="email" value="{{ old('email') }}" placeholder="zoneadmin@servenet.com" required autofocus>
    </div>
    <div class="fg fg-last">
      <label>Password</label>
      <div style="position:relative;">
        <input type="password" id="password" name="password" placeholder="Enter password" required>
        <i class="fas fa-eye" onclick="togglePassword()" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);cursor:pointer;"></i>
      </div>
    </div>
    <div class="forgot-row">
      <a href="{{ route('zone-admin.password.forgot') }}"><i class="fas fa-key"></i> Forgot password?</a>
    </div>
    <button type="submit" class="btn"><i class="fas fa-sign-in-alt"></i> Sign In</button>
  </form>
</div>
<script>
function togglePassword() {
  const input = document.getElementById('password');
  input.type = input.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
