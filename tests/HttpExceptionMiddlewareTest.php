<?php

declare(strict_types=1);

namespace PerSeo\Middleware\HttpException\Json\Test;

use PHPUnit\Framework\TestCase;
use PerSeo\Middleware\HttpException\Json\HttpExceptionMiddleware;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\App;
use Slim\Exception\HttpException;

class HttpExceptionMiddlewareTest extends TestCase
{
    private $app;
    private $responseFactory;
    private $response;
    private $stream;
    private $middleware;

    protected function setUp(): void
    {
        $this->app = $this->createMock(App::class);
        $this->responseFactory = $this->createMock(ResponseFactoryInterface::class);
        $this->response = $this->createMock(ResponseInterface::class);
        $this->stream = $this->createMock(StreamInterface::class);
        
        $this->middleware = new HttpExceptionMiddleware($this->app, $this->responseFactory);
    }

    public function testProcessSuccess(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $handler = $this->createMock(RequestHandlerInterface::class);
        
        $expectedResponse = $this->createMock(ResponseInterface::class);
        
        $handler->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willReturn($expectedResponse);
        
        $result = $this->middleware->process($request, $handler);
        
        $this->assertSame($expectedResponse, $result);
    }

    public function testProcessWithHttpException(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $handler = $this->createMock(RequestHandlerInterface::class);
        
        $httpException = new HttpException($request, 'Not Found', 404);
        
        $handler->expects($this->once())
            ->method('handle')
            ->willThrowException($httpException);
        
        $this->responseFactory->expects($this->once())
            ->method('createResponse')
            ->willReturn($this->response);
            
        $this->response->expects($this->once())
            ->method('withStatus')
            ->with(404)
            ->willReturn($this->response);
            
        $this->response->expects($this->once())
            ->method('getBody')
            ->willReturn($this->stream);
            
        $this->stream->expects($this->once())
            ->method('write')
            ->with($this->stringContains('"message":"Resource Not Found"'));
            
        $this->response->expects($this->once())
            ->method('withHeader')
            ->with('Content-Type', 'application/json')
            ->willReturn($this->response);
        
        $result = $this->middleware->process($request, $handler);
        
        $this->assertSame($this->response, $result);
    }

    public function testProcessWithDifferentStatusCode(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $handler = $this->createMock(RequestHandlerInterface::class);
        
        $httpException = new HttpException($request, 'Unauthorized', 401);
        
        $handler->expects($this->once())
            ->method('handle')
            ->willThrowException($httpException);
        
        $this->responseFactory->expects($this->once())
            ->method('createResponse')
            ->willReturn($this->response);
            
        $this->response->expects($this->once())
            ->method('withStatus')
            ->with(401)
            ->willReturn($this->response);
            
        $this->response->expects($this->once())
            ->method('getBody')
            ->willReturn($this->stream);
            
        $this->stream->expects($this->once())
            ->method('write')
            ->with($this->stringContains('"message":"Resource Not Found"'));
            
        $this->response->expects($this->once())
            ->method('withHeader')
            ->with('Content-Type', 'application/json')
            ->willReturn($this->response);
        
        $result = $this->middleware->process($request, $handler);
        
        $this->assertSame($this->response, $result);
    }
}
