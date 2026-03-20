<?php
/**
 * PHPMailer SMTP class — functional build for Aspire Visions LMS
 */
namespace PHPMailer\PHPMailer;

class SMTP
{
    const VERSION          = '6.8.0';
    const CRLF             = "\r\n";
    const DEFAULT_PORT     = 25;
    const MAX_LINE_LENGTH  = 998;
    const DEBUG_OFF        = 0;
    const DEBUG_CLIENT     = 1;
    const DEBUG_SERVER     = 2;

    public $do_debug    = self::DEBUG_OFF;
    public $Debugoutput = 'echo';
    public $do_verp     = false;
    public $Timeout     = 300;
    public $Timelimit   = 300;
    public $ErrorInfo   = '';

    protected $smtp_conn;
    protected $error       = ['error' => '', 'detail' => '', 'smtp_code' => ''];
    protected $server_caps = null;
    protected $last_reply  = '';
    protected $helo_rply   = null;

    // ── Setters ──────────────────────────────────────────────────
    public function setDebugLevel($level)  { $this->do_debug    = $level;   }
    public function setDebugOutput($out)   { $this->Debugoutput = $out;     }
    public function setTimeout($t)         { $this->Timeout     = $t;       }
    public function setTimelimit($l)       { $this->Timelimit   = $l;       }
    public function setVerp($v)            { $this->do_verp     = $v;       }

    // ── Connection ───────────────────────────────────────────────
    public function connect($host, $port = null, $timeout = 30, $options = [])
    {
        if (null === $port) { $port = self::DEFAULT_PORT; }
        $this->setError('');
        if ($this->connected()) { $this->close(); }

        $this->smtp_conn = @stream_socket_client(
            $host . ':' . $port,
            $errno, $errstr, $timeout,
            STREAM_CLIENT_CONNECT,
            stream_context_create($options)
        );

        if (!is_resource($this->smtp_conn)) {
            $this->setError('Failed to connect to server: ' . $errstr, $errstr, (string)$errno);
            return false;
        }
        stream_set_timeout($this->smtp_conn, $timeout, 0);
        $this->get_lines(); // read greeting
        return true;
    }

    public function connected()
    {
        if (is_resource($this->smtp_conn)) {
            $s = stream_get_meta_data($this->smtp_conn);
            return !$s['eof'];
        }
        return false;
    }

    public function close()
    {
        $this->setError('');
        $this->server_caps = null;
        if (is_resource($this->smtp_conn)) {
            fclose($this->smtp_conn);
            $this->smtp_conn = null;
        }
    }

    // ── TLS ──────────────────────────────────────────────────────
    public function startTLS()
    {
        if (!$this->sendCommand('STARTTLS', 'STARTTLS', 220)) { return false; }
        return (bool)stream_socket_enable_crypto(
            $this->smtp_conn, true, STREAM_CRYPTO_METHOD_SSLv23_CLIENT
        );
    }

    // ── Auth ─────────────────────────────────────────────────────
    public function authenticate($username, $password, $authtype = null, $OAuth = null)
    {
        if (!$this->server_caps) { $this->setError('Auth not allowed before EHLO'); return false; }
        if (null === $authtype) { $authtype = 'LOGIN'; }

        switch ($authtype) {
            case 'PLAIN':
                if (!$this->sendCommand('AUTH PLAIN',
                    'AUTH PLAIN ' . base64_encode("\0" . $username . "\0" . $password), 235)) {
                    return false;
                }
                break;
            case 'LOGIN':
            default:
                if (!$this->sendCommand('AUTH LOGIN', 'AUTH LOGIN', 334))         { return false; }
                if (!$this->sendCommand('Username',   base64_encode($username), 334)) { return false; }
                if (!$this->sendCommand('Password',   base64_encode($password), 235)) { return false; }
                break;
        }
        return true;
    }

    // ── SMTP Commands ────────────────────────────────────────────
    public function hello($host = '')
    {
        return (bool)($this->sendHello('EHLO', $host) || $this->sendHello('HELO', $host));
    }

    public function ehlo($host = '') { return $this->sendHello('EHLO', $host); }

    protected function sendHello($hello, $host)
    {
        $ok = $this->sendCommand($hello, $hello . ' ' . $host, 250);
        $this->helo_rply = $this->last_reply;
        if ($ok) { $this->parseCapabilities($this->helo_rply); }
        return $ok;
    }

    public function mail($from)
    {
        $verp = $this->do_verp ? ' XVERP' : '';
        return $this->sendCommand('MAIL FROM', 'MAIL FROM:<' . $from . '>' . $verp, 250);
    }

    public function recipient($address, $dsn = '')
    {
        $rcpt = empty($dsn) ? 'RCPT TO:<' . $address . '>' : 'RCPT TO:<' . $address . '> ' . $dsn;
        return $this->sendCommand('RCPT TO', $rcpt, [250, 251]);
    }

    public function data($msg_data)
    {
        if (!$this->sendCommand('DATA', 'DATA', 354)) { return false; }

        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $msg_data));
        foreach ($lines as $line) {
            foreach (str_split($line . self::CRLF, self::MAX_LINE_LENGTH) as $chunk) {
                if ('.' === substr($chunk, 0, 1)) { $chunk = '.' . $chunk; }
                $this->client_send($chunk);
            }
        }
        return $this->sendCommand('DATA END', '.', 250);
    }

    public function reset() { return $this->sendCommand('RESET', 'RSET', 250); }

    public function quit($close_on_error = true)
    {
        $ok = $this->sendCommand('QUIT', 'QUIT', 221);
        if ($ok || $close_on_error) { $this->close(); }
        return $ok;
    }

    public function sendCommand($command, $commandstring, $expect)
    {
        if (!$this->connected()) {
            $this->setError("Called $command without being connected");
            return false;
        }
        $this->client_send($commandstring . self::CRLF, $command);
        $this->last_reply = $this->get_lines();
        $matches = [];
        $code = 0;
        if (preg_match('/^(\d{3})[ -]/m', $this->last_reply, $matches)) {
            $code = (int)$matches[1];
        }
        if (is_array($expect) && in_array($code, $expect, true)) { return true; }
        if (is_int($expect)   && $code === $expect)              { return true; }
        $this->setError("$command command failed", '', (string)$code);
        return false;
    }

    public function client_send($data, $command = '')
    {
        return fwrite($this->smtp_conn, $data);
    }

    // ── Getters ──────────────────────────────────────────────────
    public function getError()         { return $this->error; }
    public function getLastReply()     { return $this->last_reply; }
    public function getServerExtList() { return $this->server_caps; }
    public function getServerExt($n)   { return ($this->server_caps && array_key_exists($n, $this->server_caps)) ? $this->server_caps[$n] : null; }

    // ── Internals ────────────────────────────────────────────────
    protected function get_lines()
    {
        if (!is_resource($this->smtp_conn)) { return ''; }
        $data    = '';
        $endtime = ($this->Timelimit > 0) ? time() + $this->Timelimit : 0;
        stream_set_timeout($this->smtp_conn, $this->Timeout);

        while (is_resource($this->smtp_conn) && !feof($this->smtp_conn)) {
            $str = @fgets($this->smtp_conn, 515);
            if ($str === false) { break; }
            $data .= $str;
            if (isset($str[3]) && ' ' === $str[3]) { break; }
            $info = stream_get_meta_data($this->smtp_conn);
            if ($info['timed_out']) { break; }
            if ($endtime && time() > $endtime) { break; }
        }
        return $data;
    }

    protected function setError($message, $detail = '', $smtp_code = '')
    {
        $this->error     = compact('message', 'detail', 'smtp_code');
        $this->ErrorInfo = $message;
    }

    protected function parseCapabilities($resp)
    {
        $this->server_caps = [];
        foreach (explode("\n", $resp) as $n => $s) {
            if ($n > 0) {
                $s = trim(substr($s, 4));
                list($cap, $params) = array_pad(explode(' ', $s, 2), 2, null);
                $this->server_caps[$cap] = $params;
            }
        }
    }
}
