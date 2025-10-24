# Project Refactoring Plan: Python 2.7 → PHP 8.4

## Overview
Modernize the curl|bash detection server from legacy Python 2.7 to PHP 8.4 with Docker support, comprehensive testing, and full documentation.

## Objectives
1. Port the timing-based curl|bash detection algorithm to modern PHP 8.4
2. Create a production-ready Docker Compose setup for easy deployment
3. Implement comprehensive tests for the detection logic
4. Document the project thoroughly with proper attribution to original research
5. Maintain backward compatibility with the original detection approach

## Implementation Checklist

### Phase 1: Project Structure & Core Implementation
- [ ] Create modern PHP project structure with proper organization
- [ ] Implement core detection algorithm in PHP 8.4
  - [ ] HTTP server handler with chunked encoding support
  - [ ] TCP buffer management and timing analysis
  - [ ] Variance calculation and detection logic
- [ ] Create configuration management system
- [ ] Implement logging and debugging capabilities

### Phase 2: Docker & Deployment
- [ ] Create Dockerfile for PHP 8.4 with required extensions
- [ ] Create docker-compose.yml for easy deployment
- [ ] Configure SSL/TLS support with self-signed certificates
- [ ] Add environment variable configuration
- [ ] Create .dockerignore file

### Phase 3: Testing
- [ ] Set up PHPUnit testing framework
- [ ] Create unit tests for detection algorithm
- [ ] Create integration tests for HTTP responses
- [ ] Create functional tests simulating curl and curl|bash
- [ ] Add test documentation

### Phase 4: Documentation
- [ ] Extract key content from original blog post
- [ ] Create comprehensive README.md with:
  - [ ] Project overview and attribution
  - [ ] How the detection works (technical explanation)
  - [ ] Installation instructions (PHP CLI and Docker)
  - [ ] Usage examples
  - [ ] Testing instructions
  - [ ] Security considerations
- [ ] Update WARP.md for new PHP architecture
- [ ] Create ARCHITECTURE.md explaining the implementation
- [ ] Add inline code documentation

### Phase 5: Final Polish
- [ ] Add GitHub Actions or CI configuration (optional)
- [ ] Create example payloads directory structure
- [ ] Add script to generate SSL certificates
- [ ] Create Makefile for common tasks
- [ ] Final testing pass
- [ ] Review and commit all changes

## Technical Architecture (PHP)

### Core Components
1. **Server.php** - Main HTTP server using built-in PHP server or ReactPHP
2. **DetectionEngine.php** - Timing analysis and curl|bash detection logic
3. **ResponseHandler.php** - Chunked encoding and payload delivery
4. **Config.php** - Configuration management
5. **Logger.php** - Request logging and debugging

### Key Technical Decisions
- Use PHP 8.4 with built-in web server for simplicity
- Implement chunked transfer encoding manually
- Use stream_socket_* functions for low-level TCP control
- Store timing data for analysis
- Support both standalone PHP and Docker deployment

## Attribution
Original research by Phil (idontplaydarts.com, 2016-04-19)
- Original blog: https://www.idontplaydarts.com/2016/04/detecting-curl-pipe-bash-server-side/
- Archived at: https://web.archive.org/

## Success Criteria
- [ ] PHP server successfully detects curl|bash vs normal curl
- [ ] Docker container deploys without manual configuration
- [ ] All tests pass
- [ ] Documentation is comprehensive and clear
- [ ] Original author is properly credited
