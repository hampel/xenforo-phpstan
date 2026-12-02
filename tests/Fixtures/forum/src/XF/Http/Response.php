<?php

namespace XF\Http;

/**
 * As XenForo declares it: no return on any method, and four that are a getter and a setter in
 * one, here as there.
 */
class Response
{
    protected $contentType = 'unknown/unknown';
    protected $httpCode = 200;
    protected $headers = [];
    protected $body = '';
    protected $compressIfAble = true;

    public function contentType($contentType = null, $charset = null)
    {
        if ($contentType === null) {
            return $this->contentType;
        }

        $this->contentType = $contentType;

        return $this;
    }

    public function httpCode($httpCode = null)
    {
        if ($httpCode === null) {
            return $this->httpCode;
        }

        $this->httpCode = intval($httpCode);

        return $this;
    }

    public function header($name, $value = null, $overwrite = true)
    {
        if ($value === null) {
            return $this->headers[$name] ?? false;
        }

        $this->headers[$name] = $value;

        return $this;
    }

    public function headerExists($name)
    {
        return isset($this->headers[$name]);
    }

    public function setDownloadFileName($fileName, $inline = false)
    {
        return $this;
    }

    public function body($body = null)
    {
        if ($body === null) {
            return $this->body;
        }

        $this->body = $body;

        return $this;
    }

    public function responseFile($fileName)
    {
        return new ResponseFile($fileName);
    }

    public function responseStream($resource, $length = null)
    {
        return new ResponseStream($resource, $length);
    }

    public function compressIfAble($compress = null)
    {
        if ($compress === null) {
            return $this->compressIfAble;
        }

        $this->compressIfAble = (bool) $compress;

        return $this;
    }
}
