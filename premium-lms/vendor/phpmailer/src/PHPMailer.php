<?php
/**
 * PHPMailer - Full Featured Email Creation and Transfer Class
 * Functional version for Aspire Visions LMS.
 * For updates: https://github.com/PHPMailer/PHPMailer
 */
namespace PHPMailer\PHPMailer;

class PHPMailer
{
    const ENCRYPTION_STARTTLS = 'tls';
    const ENCRYPTION_SMTPS    = 'ssl';
    const CHARSET_ASCII  = 'us-ascii';
    const CHARSET_ISO88591 = 'iso-8859-1';
    const CHARSET_UTF8   = 'utf-8';
    const CONTENT_TYPE_PLAINTEXT = 'text/plain';
    const CONTENT_TYPE_TEXT_CALENDAR = 'text/calendar';
    const CONTENT_TYPE_TEXT_HTML = 'text/html';
    const CONTENT_TYPE_MULTIPART_ALTERNATIVE = 'multipart/alternative';
    const CONTENT_TYPE_MULTIPART_MIXED = 'multipart/mixed';
    const CONTENT_TYPE_MULTIPART_RELATED = 'multipart/related';
    const ENCODING_7BIT  = '7bit';
    const ENCODING_UTF8  = 'utf-8';
    const ENCODING_8BIT  = '8bit';
    const ENCODING_BASE64 = 'base64';
    const ENCODING_QUOTED_PRINTABLE = 'quoted-printable';

    public $Priority;
    public $CharSet    = self::CHARSET_UTF8;
    public $ContentType = self::CONTENT_TYPE_PLAINTEXT;
    public $Encoding   = self::ENCODING_8BIT;
    public $ErrorInfo  = '';
    public $From       = 'root@localhost';
    public $FromName   = 'Root User';
    public $Sender     = '';
    public $Subject    = '';
    public $Body       = '';
    public $AltBody    = '';
    public $Ical       = '';
    public $MIMEBody   = '';
    public $MIMEHeader = '';
    public $mailHeader = '';
    public $WordWrap   = 0;
    public $Mailer     = 'mail';
    public $Sendmail   = '/usr/sbin/sendmail';
    public $UseSendmailOptions = true;
    public $ConfirmReadingTo = '';
    public $Hostname   = '';
    public $MessageID  = '';
    public $MessageDate = '';
    public $Host       = 'localhost';
    public $Port       = 25;
    public $Helo       = '';
    public $SMTPSecure = '';
    public $SMTPAutoTLS = true;
    public $SMTPAuth   = false;
    public $SMTPOptions = [];
    public $Username   = '';
    public $Password   = '';
    public $AuthType   = '';
    public $SMTPDebug  = 0;
    public $Debugoutput = 'echo';
    public $SMTPKeepAlive = false;
    public $SingleTo   = false;
    public $do_verp    = false;
    public $AllowEmpty = false;
    public $DKIM_Selector = '';
    public $DKIM_Identity  = '';
    public $DKIM_Passphrase = '';
    public $DKIM_Domain = '';
    public $DKIM_PrivateKey = '';
    public $DKIM_Body_canon = 'simple';
    public $action_function = '';
    public $XMailer    = '';
    protected $exceptions;
    protected $to       = [];
    protected $cc       = [];
    protected $bcc      = [];
    protected $ReplyTo  = [];
    protected $all_recipients = [];
    protected $RecipientsQueue = [];
    protected $ReplyToQueue = [];
    protected $attachment = [];
    protected $CustomHeader = [];
    protected $lastMessageID = '';
    protected $message_type = '';
    protected $boundary  = [];
    protected $language   = [];
    protected $error_count = 0;
    protected $sign_cert_file = '';
    protected $sign_key_file = '';
    protected $sign_extracerts_file = '';
    protected $sign_key_pass = '';
    protected $exception_occurred = false;
    protected $smtp = null;
    protected $LE = "\r\n";

    public function __construct($exceptions = null)
    {
        $this->exceptions = (bool)$exceptions;
    }

    public function __destruct()
    {
        $this->smtpClose();
    }

    public function setFrom($address, $name = '', $auto = true)
    {
        $this->From     = $address;
        $this->FromName = $name;
        return true;
    }

    public function addAddress($address, $name = '')
    {
        return $this->addOrEnqueueAnAddress('to', $address, $name);
    }

    public function addCC($address, $name = '')
    {
        return $this->addOrEnqueueAnAddress('cc', $address, $name);
    }

    public function addBCC($address, $name = '')
    {
        return $this->addOrEnqueueAnAddress('bcc', $address, $name);
    }

    public function addReplyTo($address, $name = '')
    {
        return $this->addOrEnqueueAnAddress('Reply-To', $address, $name);
    }

    protected function addOrEnqueueAnAddress($kind, $address, $name)
    {
        $address = trim($address);
        $name    = trim(preg_replace('/[\r\n]+/', '', $name));
        $this->all_recipients[strtolower($address)] = true;
        $this->{$kind}[] = [$address, $name];
        return true;
    }

    public function isHTML($isHtml = true)
    {
        if ($isHtml) {
            $this->ContentType = static::CONTENT_TYPE_TEXT_HTML;
        } else {
            $this->ContentType = static::CONTENT_TYPE_PLAINTEXT;
        }
    }

    public function isSMTP()
    {
        $this->Mailer = 'smtp';
    }

    public function isMail()
    {
        $this->Mailer = 'mail';
    }

    public function isSendmail()
    {
        $ini_sendmail_path = ini_get('sendmail_path');
        if (false === stripos($ini_sendmail_path, 'sendmail')) {
            $this->Sendmail = '/usr/sbin/sendmail';
        } else {
            $this->Sendmail = $ini_sendmail_path;
        }
        $this->Mailer = 'sendmail';
    }

    public function send()
    {
        try {
            if (!$this->preSend()) return false;
            return $this->postSend();
        } catch (Exception $exc) {
            $this->mailHeader = '';
            $this->setError($exc->getMessage());
            if ($this->exceptions) throw $exc;
            return false;
        }
    }

    public function preSend()
    {
        $this->error_count = 0;
        $this->exception_occurred = false;
        $this->mailHeader = '';
        if ((count($this->to) + count($this->cc) + count($this->bcc)) < 1) {
            throw new Exception('You must provide at least one recipient email address.');
        }
        if (empty($this->From)) {
            $this->From = 'root@localhost';
        }
        $this->message_type = $this->setMessageType();
        $this->MIMEHeader = $this->createHeader();
        $this->MIMEBody   = $this->createBody();
        return true;
    }

    public function postSend()
    {
        try {
            switch ($this->Mailer) {
                case 'smtp':     return $this->smtpSend($this->MIMEHeader, $this->MIMEBody);
                case 'sendmail':
                case 'qmail':    return $this->sendmailSend($this->MIMEHeader, $this->MIMEBody);
                default:         return $this->mailSend($this->MIMEHeader, $this->MIMEBody);
            }
        } catch (Exception $exc) {
            $this->setError($exc->getMessage());
            if ($this->exceptions) throw $exc;
            return false;
        }
    }

    protected function smtpSend($header, $body)
    {
        $bad_rcpt  = [];
        if (!$this->smtpConnect($this->SMTPOptions)) {
            throw new Exception('SMTP connect() failed. ' . implode(', ', array_column([$this->smtp->getError()], 'message')), 1);
        }
        $smtp_from = ('' == $this->Sender) ? $this->From : $this->Sender;
        if (!$this->smtp->mail($smtp_from)) {
            $this->setError('The following From address failed: ' . $smtp_from);
            throw new Exception('The following From address failed: ' . $smtp_from, 1);
        }
        $callbacks = [];
        foreach ([$this->to, $this->cc, $this->bcc] as $togroup) {
            foreach ($togroup as $to) {
                if (!$this->smtp->recipient($to[0])) {
                    $bad_rcpt[] = ['to' => $to[0], 'error' => $this->smtp->getError()['detail']];
                    $error_message = '';
                } else {
                    $callbacks[] = ['issent' => true, 'to' => $to[0]];
                }
            }
        }
        if (count($bad_rcpt) > 0 && count($callbacks) === 0) {
            $errstr = '';
            foreach ($bad_rcpt as $bad) { $errstr .= $bad['to'] . ': ' . $bad['error']; }
            throw new Exception('The following recipients failed: ' . $errstr, 1);
        }
        if (!$this->smtp->data($header . $body)) {
            throw new Exception('SMTP Error: data not accepted.', 1);
        }
        if (!$this->SMTPKeepAlive) {
            $this->smtp->quit();
            $this->smtp->close();
        }
        return true;
    }

    public function smtpConnect($options = [])
    {
        if (null === $this->smtp) { $this->smtp = $this->getSMTPInstance(); }
        if ($this->smtp->connected()) return true;

        $this->smtp->setDebugLevel($this->SMTPDebug);
        $this->smtp->setDebugOutput($this->Debugoutput);
        $this->smtp->setVerp($this->do_verp);
        $hosts = explode(';', $this->Host);
        $lastException = null;

        foreach ($hosts as $hostentry) {
            $hostinfo = [];
            if (!preg_match('/^(?:(ssl|tls):\/\/)?(.+?)(?::(\d+))?$/', trim($hostentry), $hostinfo)) continue;
            $prefix = $hostinfo[1];
            $host   = $hostinfo[2];
            $port   = (empty($hostinfo[3]) ? $this->Port : (int)$hostinfo[3]);

            if ('ssl' === $prefix || ('' === $prefix && self::ENCRYPTION_SMTPS === $this->SMTPSecure)) {
                $host = 'ssl://' . $host;
            }

            $this->smtp->setTimeout($this->Timeout);
            $this->smtp->setTimelimit($this->Timelimit ?? 300);
            if (!$this->smtp->connect($host, $port, $this->Timeout, $options)) continue;

            try {
                $hello = ($this->Helo ?: $this->serverHostname());
                $this->smtp->hello($hello);
                if ($this->SMTPAutoTLS && '' === $prefix && '' === $this->SMTPSecure && array_key_exists('STARTTLS', (array)$this->smtp->getServerExtList())) {
                    $tls_ok = $this->smtp->startTLS();
                    if ($tls_ok) { $this->smtp->hello($hello); }
                }
                if ($this->SMTPSecure === self::ENCRYPTION_STARTTLS) {
                    if (!$this->smtp->startTLS()) {
                        throw new Exception('Failed to start TLS encryption.', 1);
                    }
                    $this->smtp->hello($hello);
                }
                if ($this->SMTPAuth && !$this->smtp->authenticate($this->Username, $this->Password, $this->AuthType)) {
                    throw new Exception('SMTP Error: Could not authenticate.', 1);
                }
                return true;
            } catch (Exception $exc) {
                $lastException = $exc;
                $this->smtp->quit();
            }
        }
        if ($this->exceptions && null !== $lastException) throw $lastException;
        return false;
    }

    public function smtpClose()
    {
        if ((null !== $this->smtp) && $this->smtp->connected()) {
            $this->smtp->quit();
            $this->smtp->close();
        }
    }

    protected function getSMTPInstance()
    {
        if (!is_object($this->smtp)) { $this->smtp = new SMTP(); }
        return $this->smtp;
    }

    protected function mailSend($header, $body)
    {
        $toArr = [];
        foreach ($this->to as $toaddr) { $toArr[] = $this->addrFormat($toaddr); }
        $to      = implode(', ', $toArr);
        $params  = null;
        if (!empty($this->Sender) && ini_get('safe_mode')) {
            $params = sprintf('-f%s', $this->Sender);
        } elseif (!empty($this->Sender) && $this->UseSendmailOptions) {
            $params = sprintf('-f%s', $this->Sender);
        }
        if (!empty($this->Sender) && !ini_get('safe_mode') && ini_get('sendmail_path')) {
            $old_from = ini_get('sendmail_from');
            ini_set('sendmail_from', $this->Sender);
        }
        $result = false;
        if ($this->SingleTo && count($toArr) > 1) {
            foreach ($toArr as $toAddr) {
                $result = $this->mailPassthru($toAddr, $this->Subject, $body, $header, $params);
            }
        } else {
            $result = $this->mailPassthru($to, $this->Subject, $body, $header, $params);
        }
        if (isset($old_from)) { ini_set('sendmail_from', $old_from); }
        return $result;
    }

    protected function mailPassthru($to, $subject, $body, $header, $params)
    {
        if (null !== $params) {
            return @mail($to, $this->encodeHeader($this->secureHeader($subject)), $body, $header, $params);
        }
        return @mail($to, $this->encodeHeader($this->secureHeader($subject)), $body, $header);
    }

    protected function sendmailSend($header, $body)
    {
        if (!empty($this->Sender) && $this->UseSendmailOptions) {
            $sendmail = sprintf('%s -oi -f%s -t', escapeshellcmd($this->Sendmail), escapeshellarg($this->Sender));
        } else {
            $sendmail = sprintf('%s -oi -t', escapeshellcmd($this->Sendmail));
        }
        if ($this->SingleTo) {
            foreach ($this->to as $toaddr) {
                $mail = @popen($sendmail, 'w');
                if (!$mail) throw new Exception('Could not execute: ' . $this->Sendmail, 1);
                fputs($mail, $header);
                fputs($mail, $body);
                $result = pclose($mail);
            }
        } else {
            $mail = @popen($sendmail, 'w');
            if (!$mail) throw new Exception('Could not execute: ' . $this->Sendmail, 1);
            fputs($mail, $header);
            fputs($mail, $body);
            $result = pclose($mail);
        }
        return true;
    }

    protected function setMessageType()
    {
        $type = [];
        if (count($this->attachment) > 0) $type[] = 'attachments';
        if (!empty($this->AltBody)) $type[] = 'alt';
        if (count($type) === 0) return 'plain';
        return implode('_', $type);
    }

    protected function createHeader()
    {
        $result  = '';
        $result .= $this->headerLine('Date', $this->MessageDate ?: self::rfcDate());
        if ('' !== $this->MessageID) {
            $this->lastMessageID = $this->MessageID;
        } else {
            $this->lastMessageID = sprintf('<%s@%s>', $this->uniqueid(), $this->serverHostname());
        }
        $result .= $this->headerLine('Message-ID', $this->lastMessageID);
        if (null !== $this->Priority) {
            $result .= $this->headerLine('X-Priority', $this->Priority);
        }
        if ('' === $this->XMailer) {
            $result .= $this->headerLine('X-Mailer', 'PHPMailer 6.8.0 (https://github.com/PHPMailer/PHPMailer)');
        }
        if ('' !== $this->ConfirmReadingTo) {
            $result .= $this->headerLine('Disposition-Notification-To', '<' . $this->ConfirmReadingTo . '>');
        }
        $result .= $this->headerLine('MIME-Version', '1.0');
        $result .= $this->getMailMIME();

        $result .= $this->addrAppend('To', $this->to);
        if (count($this->cc) > 0) $result .= $this->addrAppend('Cc', $this->cc);

        $from = [[$this->From, $this->FromName]];
        $result .= $this->addrAppend('From', $from);

        if (count($this->ReplyTo) > 0) {
            $result .= $this->addrAppend('Reply-To', $this->ReplyTo);
        }
        $result .= $this->headerLine('Subject', $this->encodeHeader($this->secureHeader($this->Subject)));
        foreach ($this->CustomHeader as $header) {
            $result .= $this->headerLine(trim($header[0]), $this->encodeHeader(trim($header[1])));
        }
        if (!$this->sign_key_file) {
            $result .= $this->LE;
        }
        return $result;
    }

    protected function getMailMIME()
    {
        $result = '';
        switch ($this->message_type) {
            case 'alt':
                $result .= $this->headerLine('Content-Type', static::CONTENT_TYPE_MULTIPART_ALTERNATIVE . '; boundary="' . $this->getBoundary($this->uniqueid(), '', static::CONTENT_TYPE_MULTIPART_ALTERNATIVE, '') . '"');
                break;
            default:
                $result .= $this->textLine('Content-Type: ' . $this->ContentType . '; charset=' . $this->CharSet);
                $result .= $this->headerLine('Content-Transfer-Encoding', $this->Encoding);
                break;
        }
        return $result;
    }

    protected function createBody()
    {
        return $this->Body . $this->LE;
    }

    protected function getBoundary($uniq_id, $lang, $content_type, $encoding)
    {
        $i = 0;
        if (empty($this->boundary[$i])) {
            $this->boundary[$i] = 'b' . $uniq_id;
        }
        return $this->boundary[$i];
    }

    public function addCustomHeader($name, $value = null)
    {
        if (null === $value && strpos($name, ':') !== false) {
            list($name, $value) = explode(':', $name, 2);
        }
        $this->CustomHeader[] = [$name, $value];
        return true;
    }

    protected function headerLine($name, $value)
    {
        return $name . ': ' . $value . $this->LE;
    }

    protected function textLine($value)
    {
        return $value . $this->LE;
    }

    protected function addrAppend($type, $addr)
    {
        $addresses = [];
        foreach ($addr as $address) { $addresses[] = $this->addrFormat($address); }
        return $type . ': ' . implode(', ', $addresses) . $this->LE;
    }

    protected function addrFormat($addr)
    {
        if (empty($addr[1])) return $this->secureHeader($addr[0]);
        return $this->encodeHeader($this->secureHeader($addr[1]), 'phrase') . ' <' . $this->secureHeader($addr[0]) . '>';
    }

    public function encodeHeader($str, $position = 'text')
    {
        $matchcount = preg_match_all('/[\x80-\xFF]/', $str, $matches);
        if (!$matchcount) {
            switch (strtolower($position)) {
                case 'phrase': return (preg_match('/[\200-\377]/', $str) ? '"' . addcslashes($str, "\0..\37\177\\\"") . '"' : $str);
                default: return $str;
            }
        }
        $maxlen = 75 - 7 - strlen($this->CharSet);
        return '=?' . $this->CharSet . '?B?' . base64_encode($str) . '?=';
    }

    protected function secureHeader($str)
    {
        return trim(str_replace(["\r", "\n"], '', $str));
    }

    protected function serverHostname()
    {
        $result = '';
        if (!empty($this->Hostname)) { $result = $this->Hostname; }
        elseif (isset($_SERVER['SERVER_NAME']) && !empty($_SERVER['SERVER_NAME'])) { $result = $_SERVER['SERVER_NAME']; }
        elseif (function_exists('gethostname') && gethostname() !== false) { $result = gethostname(); }
        elseif (php_uname('n') !== false) { $result = php_uname('n'); }
        return $result;
    }

    public static function rfcDate()
    {
        date_default_timezone_set(@date_default_timezone_get());
        return date('D, j M Y H:i:s O');
    }

    protected function uniqueid()
    {
        $len = 32;
        $bytes = '';
        if (function_exists('random_bytes')) { $bytes = random_bytes($len); }
        elseif (function_exists('openssl_random_pseudo_bytes')) { $bytes = openssl_random_pseudo_bytes($len); }
        else { for ($i = 0; $i < $len; ++$i) { $bytes .= chr(mt_rand(0, 255)); } }
        return str_replace('=', '', base64_encode(hash('sha256', $bytes, true)));
    }

    protected function setError($msg)
    {
        ++$this->error_count;
        $this->ErrorInfo = $msg;
    }

    public function getLastMessageID()
    {
        return $this->lastMessageID;
    }

    public function clearAllRecipients()
    {
        $this->to = $this->cc = $this->bcc = $this->all_recipients = $this->RecipientsQueue = [];
    }

    public function clearAttachments()
    {
        $this->attachment = [];
    }

    public function clearCustomHeaders()
    {
        $this->CustomHeader = [];
    }

    public function clearAddresses()
    {
        foreach ($this->to as $to) { unset($this->all_recipients[strtolower($to[0])]); }
        $this->to = [];
    }
}
