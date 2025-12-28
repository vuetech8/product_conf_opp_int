<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\Core\Database\Database;

/**
 * Controller for Opportunity System user guide.
 * 
 * This comprehensive guide covers:
 * - System Overview & Architecture
 * - Database Schema (12 custom tables)
 * - Admin Dashboard Features
 * - Candidate Dashboard
 * - Post Configuration & Management
 * - Submission Review System (PDF & General)
 * - Application Status & Lifecycle Management
 * - Reference Approval System
 * - Review Cycle Management
 * - Offer Letter System
 * - User Roles & Permissions
 * - Developer Documentation
 * 
 * @version 4.1
 * @updated 2025-12-28
 */
class OpportunityGuideController extends ControllerBase {

  /**
   * Display the user guide.
   */
  public function userGuide() {
    $build = [];

    // Enhanced inline styles within Drupal admin
    $build['styles'] = [
      '#type' => 'html_tag',
      '#tag' => 'style',
      '#value' => '
        .govt-guide-container { max-width: 1400px; margin: 0 auto; padding: 20px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .govt-hero-card { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 50%, #06b6d4 100%); border-radius: 20px; padding: 40px; margin-bottom: 30px; color: white; text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,0.15); }
        .govt-hero-icon { font-size: 4rem; margin-bottom: 20px; animation: pulse-govt 2s infinite; }
        @keyframes pulse-govt { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.05); } }
        .govt-hero-title { font-size: 2.8rem; font-weight: 700; margin: 0 0 15px 0; text-shadow: 2px 2px 4px rgba(0,0,0,0.3); }
        .govt-hero-subtitle { font-size: 1.3rem; margin: 0 0 20px 0; opacity: 0.9; }
        .govt-badges { display: flex; justify-content: center; gap: 15px; margin-top: 25px; flex-wrap: wrap; }
        .govt-badge { display: flex; align-items: center; gap: 8px; padding: 8px 16px; background: rgba(255,255,255,0.2); border-radius: 25px; font-size: 0.9rem; font-weight: 500; }
        .govt-progress-card { background: white; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.1); padding: 35px; margin-bottom: 30px; }
        .govt-progress-header { text-align: center; margin-bottom: 30px; }
        .govt-progress-title { font-size: 2rem; color: #1e293b; margin: 0 0 10px 0; font-weight: 600; }
        .govt-progress-subtitle { color: #64748b; font-size: 1.1rem; margin: 0; }
        .govt-steps-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin: 30px 0; }
        .govt-step-card { background: white; border: 2px solid #e2e8f0; border-radius: 15px; padding: 20px; text-align: center; transition: all 0.3s ease; cursor: pointer; }
        .govt-step-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .govt-step-card.completed { border-color: #10b981; background: linear-gradient(135deg, #f0fdf4, #dcfce7); }
        .govt-step-card.active { border-color: #3b82f6; background: linear-gradient(135deg, #eff6ff, #dbeafe); animation: pulse-border-govt 2s ease-in-out infinite; }
        @keyframes pulse-border-govt { 0%, 100% { border-color: #3b82f6; } 50% { border-color: #1d4ed8; } }
        .govt-step-number { width: 45px; height: 45px; border-radius: 50%; background: #f1f5f9; color: #64748b; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.1rem; margin: 0 auto 12px; }
        .govt-step-card.completed .govt-step-number { background: #10b981; color: white; }
        .govt-step-card.active .govt-step-number { background: #3b82f6; color: white; }
        
        /* Database & Developer Section Styles */
        .db-table-card { background: white; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 20px; overflow: hidden; }
        .db-table-header { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
        .db-table-name { font-weight: 600; font-size: 1.1rem; }
        .db-table-badge { background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; }
        .db-table-content { padding: 20px; }
        .db-field-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; }
        .db-field { background: #f8fafc; padding: 8px 12px; border-radius: 6px; font-size: 0.9rem; display: flex; justify-content: space-between; align-items: center; }
        .db-field-name { font-weight: 500; color: #1e293b; }
        .db-field-type { color: #64748b; font-size: 0.8rem; }
        .db-workflow { background: #eff6ff; border-left: 4px solid #3b82f6; padding: 15px; margin-top: 15px; border-radius: 0 8px 8px 0; }
        .db-workflow strong { color: #1e40af; }
        
        /* Status Badge Styles */
        .status-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin: 20px 0; }
        .status-item { text-align: center; padding: 15px; border-radius: 10px; background: white; border: 1px solid #e2e8f0; }
        .status-badge-large { display: inline-block; padding: 8px 16px; border-radius: 20px; font-weight: 600; font-size: 0.9rem; margin-bottom: 8px; }
        .status-submitted { background: #dbeafe; color: #1e40af; }
        .status-accepted { background: #dcfce7; color: #166534; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
        .status-offer_sent { background: #fef3c7; color: #92400e; }
        .status-joined { background: #e0e7ff; color: #3730a3; }
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-discontinued { background: #fecaca; color: #7f1d1d; }
        
        /* Quick Links Grid */
        .quick-links-section { background: #f8fafc; border-radius: 15px; padding: 25px; margin: 25px 0; }
        .quick-links-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px; }
        .quick-link-card { display: flex; align-items: center; gap: 15px; background: white; border: 2px solid #e5e7eb; border-radius: 10px; padding: 20px; text-decoration: none; color: inherit; transition: all 0.3s ease; }
        .quick-link-card:hover { border-color: #3b82f6; transform: translateY(-2px); box-shadow: 0 4px 15px rgba(59, 130, 246, 0.1); text-decoration: none; }
        .quick-link-icon { font-size: 2rem; }
        .quick-link-content h4 { margin: 0 0 5px 0; color: #1e293b; font-size: 1rem; }
        .quick-link-content p { margin: 0; color: #64748b; font-size: 0.85rem; }
        
        /* Service/Hook Documentation */
        .code-doc-card { background: #1e293b; color: #e2e8f0; border-radius: 10px; margin: 15px 0; overflow: hidden; }
        .code-doc-header { background: #0f172a; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }
        .code-doc-title { color: #60a5fa; font-weight: 600; }
        .code-doc-type { background: #3b82f6; color: white; padding: 2px 10px; border-radius: 12px; font-size: 0.75rem; }
        .code-doc-body { padding: 20px; font-family: monospace; font-size: 0.9rem; line-height: 1.6; }
        .code-doc-body .method { color: #fbbf24; }
        .code-doc-body .class { color: #34d399; }
        .code-doc-body .comment { color: #64748b; }
        .govt-step-title { font-weight: 600; color: #1e293b; margin-bottom: 8px; font-size: 0.95rem; }
        .govt-step-desc { color: #64748b; font-size: 0.85rem; line-height: 1.4; }
        
        .govt-sections-grid { display: grid; gap: 25px; margin-top: 30px; }
        .govt-section-card { background: white; border-radius: 15px; box-shadow: 0 8px 25px rgba(0,0,0,0.08); overflow: hidden; border: 1px solid #f1f5f9; margin-bottom: 20px; }
        
        .govt-section-card details { border: none; }
        .govt-section-card details > summary { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: white; padding: 25px; cursor: pointer; font-size: 1.2rem; font-weight: 600; display: flex; justify-content: space-between; align-items: center; transition: all 0.3s ease; list-style: none; }
        .govt-section-card details > summary::-webkit-details-marker { display: none; }
        .govt-section-card details > summary::after { content: "▼"; font-size: 1rem; transition: transform 0.3s ease; }
        .govt-section-card details[open] > summary::after { transform: rotate(180deg); }
        .govt-section-card details > summary:hover { background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); }
        
        .govt-section-content { padding: 30px; background: #fafbfc; }
        .govt-section-actions { padding: 20px 30px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; gap: 15px; flex-wrap: wrap; }
        
        .section-description { font-size: 1.1rem; color: #4b5563; margin-bottom: 25px; padding: 20px; background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border-radius: 12px; border-left: 4px solid #3b82f6; }
        .checklist h4 { color: #1e293b; font-size: 1.3rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .section-steps { list-style: none; padding: 0; margin: 0; }
        .section-steps li { display: flex; align-items: flex-start; gap: 15px; padding: 20px; background: white; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 15px; transition: all 0.3s ease; }
        .section-steps li:hover { border-color: #3b82f6; box-shadow: 0 4px 15px rgba(59, 130, 246, 0.1); transform: translateY(-2px); }
        .step-number { background: #3b82f6; color: white; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem; flex-shrink: 0; }
        .step-content strong { display: block; color: #1e293b; font-size: 1.1rem; margin-bottom: 5px; font-weight: 600; }
        .step-content p { margin: 0; color: #64748b; line-height: 1.5; }
        
        .govt-btn { padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 500; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.3s ease; margin-right: 10px; margin-bottom: 10px; }
        .govt-btn-primary { background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); color: white !important; }
        .govt-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(59,130,246,0.4); text-decoration: none; color: white !important; }
        .govt-btn-secondary { background: white; color: #374151 !important; border: 2px solid #e5e7eb; }
        .govt-btn-secondary:hover { background: #f9fafb; text-decoration: none; }
        .govt-btn-success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white !important; }
        .govt-btn-success:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(16,185,129,0.4); text-decoration: none; color: white !important; }
        .govt-btn-warning { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white !important; }
        .govt-btn-warning:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(245,158,11,0.4); text-decoration: none; color: white !important; }
        
        /* Feature Cards */
        .feature-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin: 25px 0; }
        .feature-card { background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 25px; transition: all 0.3s ease; }
        .feature-card:hover { border-color: #3b82f6; box-shadow: 0 8px 25px rgba(59,130,246,0.1); transform: translateY(-3px); }
        .feature-card h4 { color: #1e293b; font-size: 1.15rem; margin: 0 0 12px 0; display: flex; align-items: center; gap: 10px; }
        .feature-card p { color: #64748b; font-size: 0.95rem; line-height: 1.5; margin: 0 0 15px 0; }
        .feature-card ul { margin: 0; padding-left: 20px; color: #4b5563; }
        .feature-card ul li { margin-bottom: 6px; font-size: 0.9rem; }
        
        /* Workflow Diagram */
        .workflow-container { background: #f8fafc; border-radius: 12px; padding: 25px; margin: 20px 0; }
        .workflow-steps { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: center; }
        .workflow-step { background: white; border: 2px solid #e2e8f0; border-radius: 8px; padding: 12px 20px; text-align: center; min-width: 120px; }
        .workflow-step.active { border-color: #3b82f6; background: #eff6ff; }
        .workflow-step.success { border-color: #10b981; background: #f0fdf4; }
        .workflow-step.warning { border-color: #f59e0b; background: #fffbeb; }
        .workflow-step.danger { border-color: #ef4444; background: #fef2f2; }
        .workflow-arrow { color: #9ca3af; font-size: 1.5rem; }
        
        /* Info Box */
        .info-box { background: #eff6ff; border: 1px solid #c7d2fe; border-radius: 10px; padding: 20px; margin: 20px 0; }
        .info-box.warning { background: #fffbeb; border-color: #fde68a; }
        .info-box.success { background: #f0fdf4; border-color: #bbf7d0; }
        .info-box.danger { background: #fef2f2; border-color: #fecaca; }
        .info-box h5 { margin: 0 0 10px 0; color: #1e40af; display: flex; align-items: center; gap: 8px; }
        .info-box.warning h5 { color: #92400e; }
        .info-box.success h5 { color: #166534; }
        .info-box.danger h5 { color: #991b1b; }
        .info-box p, .info-box ul { margin: 0; color: #374151; font-size: 0.95rem; }
        .info-box ul { padding-left: 20px; margin-top: 10px; }
        
        /* Reference Verification Specific Styles */
        .reference-verification-complete-guide { background: #fafbfc; border-radius: 15px; padding: 25px; margin-top: 20px; }
        .reference-verification-complete-guide .guide-header { text-align: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #e2e8f0; }
        .reference-verification-complete-guide .guide-subtitle { color: #64748b; font-size: 1.1rem; margin: 10px 0 20px 0; }
        .reference-verification-complete-guide .guide-badges { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; }
        .reference-verification-complete-guide .badge { padding: 6px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 500; }
        .reference-verification-complete-guide .badge-success { background: #dcfce7; color: #166534; }
        .reference-verification-complete-guide .badge-info { background: #dbeafe; color: #1e40af; }
        .reference-verification-complete-guide .badge-primary { background: #e0e7ff; color: #3730a3; }
        .reference-verification-complete-guide .badge-warning { background: #fef3c7; color: #92400e; }
        .reference-verification-complete-guide .guide-content-wrapper { background: white; border-radius: 12px; padding: 30px; margin: 20px 0; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .reference-verification-complete-guide .guide-footer { margin-top: 30px; padding-top: 20px; border-top: 2px solid #e2e8f0; }
        .reference-verification-complete-guide .quick-links-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-top: 15px; }
        .reference-verification-complete-guide .quick-link-card { display: block; background: white; border: 2px solid #e5e7eb; border-radius: 10px; padding: 20px; text-decoration: none; color: inherit; transition: all 0.3s ease; }
        .reference-verification-complete-guide .quick-link-card:hover { border-color: #3b82f6; transform: translateY(-2px); box-shadow: 0 4px 15px rgba(59, 130, 246, 0.1); text-decoration: none; }
        .reference-verification-complete-guide .quick-link-card h5 { margin: 0 0 8px 0; color: #1e293b; font-size: 1.1rem; }
        .reference-verification-complete-guide .quick-link-card p { margin: 0; color: #64748b; font-size: 0.9rem; line-height: 1.4; }
        .reference-verification-complete-guide .reference-toc { background: #eff6ff; border: 1px solid #c7d2fe; border-radius: 10px; padding: 20px; margin: 20px 0; }
        .reference-verification-complete-guide .reference-toc h3 { margin-top: 0; color: #1e40af; }
        .reference-verification-complete-guide .reference-section { margin: 30px 0; }
        .reference-verification-complete-guide .reference-section h2 { color: #1e293b; border-bottom: 2px solid #3b82f6; padding-bottom: 8px; margin-bottom: 20px; }
        .reference-verification-complete-guide .reference-section h3 { color: #374151; margin-top: 25px; margin-bottom: 12px; }
        .reference-verification-complete-guide .reference-section h4 { color: #4b5563; margin-top: 20px; margin-bottom: 10px; }
        .reference-verification-complete-guide pre { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 16px; overflow-x: auto; font-size: 0.9rem; }
        .reference-verification-complete-guide code { background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 0.85em; color: #374151; }
        .reference-verification-complete-guide blockquote { background: #fefce8; border-left: 4px solid #facc15; padding: 15px 20px; margin: 15px 0; border-radius: 0 6px 6px 0; }
        .reference-verification-complete-guide ul, .reference-verification-complete-guide ol { padding-left: 20px; }
        .reference-verification-complete-guide li { margin-bottom: 6px; line-height: 1.5; }
        .reference-verification-complete-guide .alert { padding: 15px 20px; border-radius: 8px; margin: 15px 0; }
        .reference-verification-complete-guide .alert-info { background: #eff6ff; border: 1px solid #c7d2fe; color: #1e40af; }
        
        /* Role Badge Styles */
        .role-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; margin-right: 8px; }
        .role-candidate { background: #dbeafe; color: #1e40af; }
        .role-admin { background: #fef3c7; color: #92400e; }
        .role-faculty { background: #e0e7ff; color: #3730a3; }
        
        /* Table Styles */
        .guide-table { width: 100%; border-collapse: collapse; margin: 20px 0; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .guide-table th { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: white; padding: 15px; text-align: left; font-weight: 600; }
        .guide-table td { padding: 12px 15px; border-bottom: 1px solid #e2e8f0; }
        .guide-table tr:last-child td { border-bottom: none; }
        .guide-table tr:hover td { background: #f8fafc; }
        
        @media (max-width: 768px) {
            .govt-guide-container { padding: 10px; }
            .govt-hero-card { padding: 25px; }
            .govt-hero-title { font-size: 2rem; }
            .govt-steps-grid { grid-template-columns: repeat(2, 1fr); }
            .feature-grid { grid-template-columns: 1fr; }
            .workflow-steps { flex-direction: column; }
            .workflow-arrow { transform: rotate(90deg); }
            .reference-verification-complete-guide .quick-links-grid { grid-template-columns: 1fr; }
        }
      ',
    ];

    $build['container_open'] = [
      '#markup' => '<div class="govt-guide-container">',
    ];

    // Hero Section
    $build['hero'] = [
      '#markup' => '
      <div class="govt-hero-card">
        <div class="govt-hero-icon">🏛️</div>
        <h1 class="govt-hero-title">IIST Opportunity Management System</h1>
        <p class="govt-hero-subtitle">Complete User & Developer Guide for Opportunity Applications</p>
        <div class="govt-badges">
          <div class="govt-badge">🔖 v4.1</div>
          <div class="govt-badge">✅ Production Ready</div>
          <div class="govt-badge">🎯 IIST Compatible</div>
          <div class="govt-badge">📊 12 Database Tables</div>
          <div class="govt-badge">🔐 Role-Based Access</div>
        </div>
      </div>',
    ];

    // Progress Section - Updated with all modules
    $build['progress'] = [
      '#markup' => '
      <div class="govt-progress-card">
        <div class="govt-progress-header">
          <h2 class="govt-progress-title">🎯 System Modules Overview</h2>
          <p class="govt-progress-subtitle">Complete feature set of the Opportunity Management System</p>
        </div>
        <div class="govt-steps-grid">
          <div class="govt-step-card completed">
            <div class="govt-step-number">✓</div>
            <div class="govt-step-title">Post Config</div>
            <div class="govt-step-desc">Create & manage opportunity posts</div>
          </div>
          <div class="govt-step-card completed">
            <div class="govt-step-number">✓</div>
            <div class="govt-step-title">Submissions</div>
            <div class="govt-step-desc">PDF & General application review</div>
          </div>
          <div class="govt-step-card completed">
            <div class="govt-step-number">✓</div>
            <div class="govt-step-title">References</div>
            <div class="govt-step-desc">Automated reference verification</div>
          </div>
          <div class="govt-step-card completed">
            <div class="govt-step-number">✓</div>
            <div class="govt-step-title">Lifecycle</div>
            <div class="govt-step-desc">Status & offer management</div>
          </div>
          <div class="govt-step-card completed">
            <div class="govt-step-number">✓</div>
            <div class="govt-step-title">Review Cycles</div>
            <div class="govt-step-desc">Batch & quarterly cycles</div>
          </div>
          <div class="govt-step-card completed">
            <div class="govt-step-number">✓</div>
            <div class="govt-step-title">Candidate Portal</div>
            <div class="govt-step-desc">Dashboard & applications</div>
          </div>
          <div class="govt-step-card completed">
            <div class="govt-step-number">✓</div>
            <div class="govt-step-title">Offer Letters</div>
            <div class="govt-step-desc">Send & track offers</div>
          </div>
          <div class="govt-step-card completed">
            <div class="govt-step-number">✓</div>
            <div class="govt-step-title">Email Templates</div>
            <div class="govt-step-desc">Configurable email templates</div>
          </div>
        </div>
      </div>',
    ];

    $build['header'] = [
      '#markup' => '<div class="guide-header">
        <h1>📖 IIST Opportunity Management System - Complete Guide</h1>
        <p>Comprehensive documentation for candidates, administrators, and developers.</p>
      </div>',
    ];

    $build['container'] = [
      '#markup' => '<div class="guide-container">',
    ];

    $build['toc'] = [
      '#markup' => $this->getTableOfContents(),
    ];

    $build['content'] = [
      '#markup' => $this->getGuideContent(),
    ];

    $build['container_close'] = [
      '#markup' => '</div>',
    ];

    $build['#attached']['library'][] = 'avt_opportunity/user-guide';

    return $build;
  }

  /**
   * Display a specific guide section.
   */
  public function guideSection($section) {
    return $this->userGuide();
  }

  /**
   * Get guide sections.
   */
  protected function getGuideSections() {
    return [
      'content_types' => [
        'title' => '🏗️ Step 1: Create Content Types',
        'description' => 'Set up the fundamental content structure for opportunities and companies.',
        'content' => $this->getContentTypesContent(),
        'actions' => $this->getContentTypesActions(),
        'detailed_content' => $this->getContentTypesDetailedContent(),
      ],
      'webforms' => [
        'title' => '📝 Step 2: Create Application Forms',
        'description' => 'Set up job application and registration forms.',
        'content' => $this->getWebformsContent(),
        'actions' => $this->getWebformsActions(),
        'detailed_content' => $this->getWebformsDetailedContent(),
      ],
      'reference_verification' => [
        'title' => '🔄 Step 3: Reference Verification System',
        'description' => 'Complete setup guide for IIST automated reference verification.',
        'content' => $this->getReferenceVerificationContent(),
        'actions' => $this->getReferenceVerificationActions(),
        'detailed_content' => $this->getReferenceVerificationDetailedContent(),
      ],
      'permissions' => [
        'title' => '🔐 Step 4: Configure Permissions',
        'description' => 'Set up user roles and access permissions.',
        'content' => $this->getPermissionsContent(),
        'actions' => $this->getPermissionsActions(),
        'detailed_content' => $this->getPermissionsDetailedContent(),
      ],
      'configuration' => [
        'title' => '⚙️ Step 5: System Configuration',
        'description' => 'Configure system settings and integrations.',
        'content' => $this->getConfigurationContent(),
        'actions' => $this->getConfigurationActions(),
        'detailed_content' => $this->getConfigurationDetailedContent(),
      ],
    ];
  }

  /**
   * Content types section.
   */
  protected function getContentTypesContent() {
    return '
    <div class="section-description">
      Create the foundation of your opportunity system by setting up content types for government job opportunities and applications.
    </div>
    
    <div class="checklist">
      <h4>📋 Required Content Types:</h4>
      <ul class="section-steps">
        <li><div class="step-number">1</div><div class="step-content"><strong>Opportunity</strong><p>Government job postings, internships, and career opportunities</p></div></li>
        <li><div class="step-number">2</div><div class="step-content"><strong>Application</strong><p>Job application records (optional, can use webforms instead)</p></div></li>
      </ul>
    </div>';
  }

  protected function getContentTypesActions() {
    return '<div class="section-actions">
      ' . Link::createFromRoute('Create Content Type', 'node.type_add', [], ['attributes' => ['class' => ['btn-primary']]])->toString() . '
      ' . Link::createFromRoute('View Content Types', 'entity.node_type.collection', [], ['attributes' => ['class' => ['btn-secondary']]])->toString() . '
      ' . Link::createFromRoute('Detailed Instructions', 'avt_opportunity.content_types', [], ['attributes' => ['class' => ['btn-secondary']]])->toString() . '
    </div>';
  }

  protected function getContentTypesDetailedContent() {
    return '
    <h3>Creating Content Types for Government Opportunity System</h3>
    
    <div class="content-type-setup">
      <h4>1. Opportunity Content Type</h4>
      <p><strong>Path:</strong> Structure > Content types > Add content type</p>
      
      <div class="field-specifications">
        <h5>Basic Settings:</h5>
        <ul>
          <li><strong>Name:</strong> Opportunity</li>
          <li><strong>Machine name:</strong> opportunity</li>
          <li><strong>Description:</strong> Government job opportunities, internships, and career postings</li>
        </ul>
        
        <h5>Required Fields:</h5>
        <ul>
          <li><strong>Position Title</strong> (Text - single line, required)</li>
          <li><strong>Department/Ministry</strong> (Text - single line, required)</li>
          <li><strong>Job Description</strong> (Text - formatted, long, required)</li>
          <li><strong>Eligibility Criteria</strong> (Text - formatted, long, required)</li>
          <li><strong>Position Type</strong> (List - Permanent, Temporary, Contract, Internship, Fellowship)</li>
          <li><strong>Location</strong> (Text - single line, required)</li>
          <li><strong>Pay Scale/Grade</strong> (Text - single line)</li>
          <li><strong>Application Deadline</strong> (Date, required)</li>
          <li><strong>Experience Required</strong> (Text - single line)</li>
          <li><strong>Qualifications Required</strong> (Text - formatted, long, required)</li>
          <li><strong>Benefits</strong> (Text - formatted, long)</li>
          <li><strong>Contact Email</strong> (Email, required)</li>
          <li><strong>Application Process</strong> (Text - formatted, long)</li>
          <li><strong>Selection Process</strong> (Text - formatted)</li>
          <li><strong>Number of Positions</strong> (Number - integer)</li>
        </ul>
      </div>
    </div>';
  }

  /**
   * Reference verification section.
   */
  protected function getReferenceVerificationContent() {
    return '
    <div class="section-description">
      Set up automated reference verification for IIST job applications with email-based verification system.
    </div>
    
    <div class="checklist">
      <h4>🔄 Reference System Components:</h4>
      <ul class="section-steps">
        <li><div class="step-number">1</div><div class="step-content"><strong>Installation & Setup</strong><p>Complete system installation and basic configuration</p></div></li>
        <li><div class="step-number">2</div><div class="step-content"><strong>User Roles & Permissions</strong><p>Configure HR staff, candidates, and reference provider access</p></div></li>
        <li><div class="step-number">3</div><div class="step-content"><strong>Webform Integration</strong><p>Add reference verification to job application forms</p></div></li>
        <li><div class="step-number">4</div><div class="step-content"><strong>Email Configuration</strong><p>Set up SMTP and customize email templates</p></div></li>
        <li><div class="step-number">5</div><div class="step-content"><strong>Admin Dashboard</strong><p>Configure management interface for HR staff</p></div></li>
      </ul>
    </div>';
  }

  protected function getReferenceVerificationActions() {
    return '<div class="section-actions">
      ' . Link::createFromRoute('Reference Dashboard', 'avt_custom_webform.dashboard', [], ['attributes' => ['class' => ['govt-btn', 'govt-btn-primary'], 'target' => '_blank']])->toString() . '
      ' . Link::createFromRoute('AVT Settings', 'avt_custom_webform.settings', [], ['attributes' => ['class' => ['govt-btn', 'govt-btn-secondary']]])->toString() . '
      ' . Link::createFromRoute('Manage Applications', 'avt_custom_webform.applications', [], ['attributes' => ['class' => ['govt-btn', 'govt-btn-secondary']]])->toString() . '
    </div>';
  }

  protected function getReferenceVerificationDetailedContent() {
    // Read the complete user manual from the file and display it directly
    $module_path = \Drupal::service('extension.list.module')->getPath('avt_custom_webform');
    $manual_path = DRUPAL_ROOT . '/' . $module_path . '/USER_MANUAL.md';
    
    if (file_exists($manual_path)) {
      $manual_content = file_get_contents($manual_path);
      
      // Convert Markdown to HTML for better display
      $html_content = $this->convertMarkdownToHtml($manual_content);
      
      return '
      <div class="reference-verification-complete-guide">
        <div class="guide-header">
          <h2>📋 IIST Reference Verification System - Complete User Guide</h2>
          <p class="guide-subtitle">Complete setup and usage instructions for managing IIST job application reference verification system.</p>
          <div class="guide-badges">
            <span class="badge badge-success">✅ IIST Ready</span>
            <span class="badge badge-info">📧 Automated</span>
            <span class="badge badge-primary">🔒 Secure</span>
            <span class="badge badge-warning">📊 Dashboard Included</span>
          </div>
        </div>
        
        <div class="guide-content-wrapper">
          ' . $html_content . '
        </div>
        
        <div class="guide-footer">
          <h4>🚀 Quick Access Links</h4>
          <div class="quick-links-grid">
            <a href="/admin/avt-reference/dashboard" class="quick-link-card" target="_blank">
              <h5>📊 Reference Dashboard</h5>
              <p>Main management interface for HR staff</p>
            </a>
            <a href="/admin/avt-reference/applications" class="quick-link-card" target="_blank">
              <h5>📝 Applications Management</h5>
              <p>View and manage job applications</p>
            </a>
            <a href="/admin/config/avt-custom-webform/settings" class="quick-link-card" target="_blank">
              <h5>⚙️ System Settings</h5>
              <p>Configure reference verification system</p>
            </a>
            <a href="/admin/avt-reference/queue" class="quick-link-card" target="_blank">
              <h5>📧 Email Queue</h5>
              <p>Monitor email processing status</p>
            </a>
          </div>
        </div>
      </div>';
    }
    
    return $this->getFallbackReferenceContent();
  }

  /**
   * Get fallback reference content if manual file is not available.
   */
  protected function getFallbackReferenceContent() {
    return '
    <div class="reference-verification-summary">
      <h3>📋 IIST Reference Verification System</h3>
      
      <div class="system-overview">
        <h4>🎯 System Overview</h4>
        <p>The IIST Reference Verification System automates the reference checking process for IIST job applications, handling three distinct workflows:</p>
        
        <div class="workflow-grid">
          <div class="workflow-card">
            <h5>🏢 IIST Faculty Positions</h5>
            <ul>
              <li>Academic and professional references required</li>
              <li>Extended verification periods</li>
              <li>Automated email-based verification</li>
            </ul>
          </div>
          
          <div class="workflow-card">
            <h5>💼 IIST Staff Positions</h5>
            <ul>
              <li>Professional references from employers</li>
              <li>Streamlined verification process</li>
              <li>Standard verification timelines</li>
            </ul>
          </div>
          
          <div class="workflow-card">
            <h5>🎓 IIST Research Positions</h5>
            <ul>
              <li>Academic supervisors and collaborators</li>
              <li>Research-focused verification</li>
              <li>Extended evaluation periods</li>
            </ul>
          </div>
        </div>
      </div>
      
      <div class="alert alert-info">
        <h4>📄 Complete User Manual</h4>
        <p>The detailed user manual is available in the module directory. For complete setup instructions, configuration details, and troubleshooting guides, please refer to the USER_MANUAL.md file.</p>
      </div>
    </div>';
  }

  /**
   * Convert basic Markdown to HTML for display.
   */
  protected function convertMarkdownToHtml($markdown) {
    // Enhanced markdown conversion for better display
    $html = $markdown;
    
    // Convert headers with proper hierarchy
    $html = preg_replace('/^#### (.+)$/m', '<h4>$1</h4>', $html);
    $html = preg_replace('/^### (.+)$/m', '<h3>$1</h3>', $html);
    $html = preg_replace('/^## (.+)$/m', '<h2>$1</h2>', $html);
    $html = preg_replace('/^# (.+)$/m', '<h1>$1</h1>', $html);
    
    // Convert code blocks with language detection
    $html = preg_replace('/```(\w+)?\n?(.*?)\n?```/s', '<div class="code-block"><pre><code class="language-$1">$2</code></pre></div>', $html);
    $html = preg_replace('/`([^`\n]+)`/', '<code>$1</code>', $html);
    
    // Convert blockquotes
    $html = preg_replace('/^> (.+)$/m', '<blockquote>$1</blockquote>', $html);
    
    // Convert tables (basic support)
    $html = preg_replace('/\|(.+)\|/m', '<tr><td>' . str_replace('|', '</td><td>', '$1') . '</td></tr>', $html);
    
    // Convert links
    $html = preg_replace('/\[([^\]]+)\]\(([^\)]+)\)/', '<a href="$2" target="_blank">$1</a>', $html);
    
    // Convert lists with better nesting
    $html = preg_replace('/^\s*[-\*\+] (.+)$/m', '<li>$1</li>', $html);
    $html = preg_replace('/^\s*(\d+)\. (.+)$/m', '<li>$2</li>', $html);
    
    // Wrap consecutive list items in ul/ol tags
    $html = preg_replace('/(<li>.*?<\/li>)(\s*\n\s*<li>.*?<\/li>)*/s', '<ul>$0</ul>', $html);
    
    // Convert bold and italic with better patterns
    $html = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html);
    $html = preg_replace('/\*([^\*\n]+?)\*/', '<em>$1</em>', $html);
    
    // Convert horizontal rules
    $html = preg_replace('/^---$/m', '<hr>', $html);
    
    // Add section dividers for major sections
    $html = preg_replace('/<h2>([^<]+)<\/h2>/', '<div class="reference-section"><h2>$1</h2>', $html);
    $html = preg_replace('/<div class="reference-section">([^<]*<\/h2>.*?)(?=<div class="reference-section">|$)/s', '$1</div>', $html);
    
    // Convert line breaks to paragraphs
    $html = preg_replace('/\n\n+/', '</p><p>', $html);
    $html = '<p>' . $html . '</p>';
    
    // Clean up empty paragraphs and fix malformed HTML
    $html = preg_replace('/<p><\/p>/', '', $html);
    $html = preg_replace('/<p>(<h[1-6]>.*?<\/h[1-6]>)<\/p>/', '$1', $html);
    $html = preg_replace('/<p>(<div.*?>)<\/p>/', '$1', $html);
    $html = preg_replace('/<p>(<\/div>)<\/p>/', '$1', $html);
    $html = preg_replace('/<p>(<ul>.*?<\/ul>)<\/p>/s', '$1', $html);
    $html = preg_replace('/<p>(<ol>.*?<\/ol>)<\/p>/s', '$1', $html);
    $html = preg_replace('/<p>(<blockquote>.*?<\/blockquote>)<\/p>/s', '$1', $html);
    $html = preg_replace('/<p>(<pre>.*?<\/pre>)<\/p>/s', '$1', $html);
    $html = preg_replace('/<p>(<hr>)<\/p>/', '$1', $html);
    
    // Add table of contents
    preg_match_all('/<h([2-3])>([^<]+)<\/h[2-3]>/', $html, $matches, PREG_SET_ORDER);
    $toc = '<div class="reference-toc"><h3>📚 Table of Contents</h3><ul>';
    foreach ($matches as $match) {
      $level = $match[1];
      $title = strip_tags($match[2]);
      $anchor = strtolower(preg_replace('/[^a-z0-9]+/', '-', $title));
      $html = str_replace($match[0], '<h' . $level . ' id="' . $anchor . '">' . $match[2] . '</h' . $level . '>', $html);
      $indent = $level == 3 ? 'style="margin-left: 20px;"' : '';
      $toc .= '<li ' . $indent . '><a href="#' . $anchor . '">' . $title . '</a></li>';
    }
    $toc .= '</ul></div>';
    
    // Insert TOC after the first h1
    $html = preg_replace('/(<h1>.*?<\/h1>)/', '$1' . $toc, $html, 1);
    
    return $html;
  }

  /**
   * Webforms section.
   */
  protected function getWebformsContent() {
    return '
    <div class="section-description">
      Create application forms for candidates to apply for government opportunities and register on your platform.
    </div>
    
    <div class="checklist">
      <h4>📝 Required Forms:</h4>
      <ul class="section-steps">
        <li><div class="step-number">1</div><div class="step-content"><strong>Job Application Form</strong><p>Standard application form for all government opportunities</p></div></li>
        <li><div class="step-number">2</div><div class="step-content"><strong>Candidate Registration</strong><p>User registration with profile information</p></div></li>
        <li><div class="step-number">3</div><div class="step-content"><strong>Department Registration</strong><p>Government department registration for posting opportunities</p></div></li>
      </ul>
    </div>';
  }

  protected function getWebformsActions() {
    return '<div class="section-actions">
      ' . Link::createFromRoute('Create Webform', 'entity.webform.add_form', [], ['attributes' => ['class' => ['btn-primary']]])->toString() . '
      ' . Link::createFromRoute('Manage Webforms', 'entity.webform.collection', [], ['attributes' => ['class' => ['btn-secondary']]])->toString() . '
      ' . Link::createFromRoute('Form Generator', 'avt_opportunity.webforms', [], ['attributes' => ['class' => ['btn-secondary']]])->toString() . '
    </div>';
  }

  protected function getWebformsDetailedContent() {
    return '
    <h3>Creating Application Forms</h3>
    
    <div class="webform-setup">
      <h4>1. Job Application Form</h4>
      <p><strong>Machine name:</strong> job_application</p>
      
      <div class="form-fields">
        <h5>Personal Information:</h5>
        <ul>
          <li>Full Name (required)</li>
          <li>Email Address (required)</li>
          <li>Phone Number (required)</li>
          <li>Current Address</li>
          <li>Date of Birth</li>
        </ul>
        
        <h5>Professional Information:</h5>
        <ul>
          <li>Current Position</li>
          <li>Years of Experience</li>
          <li>Education Level</li>
          <li>Skills (checkboxes)</li>
          <li>Resume Upload (required)</li>
          <li>Cover Letter</li>
          <li>Portfolio/LinkedIn URL</li>
        </ul>
        
        <h5>Application Specific:</h5>
        <ul>
          <li>Position Applied For (entity reference)</li>
          <li>Expected Salary</li>
          <li>Available Start Date</li>
          <li>Willing to Relocate</li>
          <li>Additional Comments</li>
        </ul>
      </div>
    </div>';
  }

  /**
   * Permissions section.
   */
  protected function getPermissionsContent() {
    return '
    <div class="section-description">
      Configure user roles and permissions to control who can create, edit, and view different types of content.
    </div>
    
    <div class="checklist">
      <h4>👥 User Roles:</h4>
      <ul class="section-steps">
        <li><div class="step-number">1</div><div class="step-content"><strong>Job Seeker</strong><p>Can view opportunities and submit applications</p></div></li>
        <li><div class="step-number">2</div><div class="step-content"><strong>Employer</strong><p>Can create and manage opportunity postings</p></div></li>
        <li><div class="step-number">3</div><div class="step-content"><strong>HR Manager</strong><p>Can manage all opportunities and applications</p></div></li>
        <li><div class="step-number">4</div><div class="step-content"><strong>Administrator</strong><p>Full system access and configuration</p></div></li>
      </ul>
    </div>';
  }

  protected function getPermissionsActions() {
    return '<div class="section-actions">
      ' . Link::createFromRoute('Manage Roles', 'entity.user_role.collection', [], ['attributes' => ['class' => ['btn-primary']]])->toString() . '
      ' . Link::createFromRoute('Permissions', 'user.admin_permissions', [], ['attributes' => ['class' => ['btn-secondary']]])->toString() . '
    </div>';
  }

  protected function getPermissionsDetailedContent() {
    return '
    <h3>Setting Up User Roles and Permissions</h3>
    
    <div class="permissions-setup">
      <h4>Job Seeker Role Permissions:</h4>
      <ul>
        <li>✅ View published opportunity content</li>
        <li>✅ Submit job application webforms</li>
        <li>✅ Create and edit own user profile</li>
        <li>✅ View company profiles</li>
        <li>❌ Create or edit opportunities</li>
        <li>❌ Access admin sections</li>
      </ul>
      
      <h4>Employer Role Permissions:</h4>
      <ul>
        <li>✅ Create opportunity content</li>
        <li>✅ Edit own opportunity content</li>
        <li>✅ View job applications for own postings</li>
        <li>✅ Create and edit company profiles</li>
        <li>❌ View other employers\' applications</li>
        <li>❌ Access system configuration</li>
      </ul>
      
      <h4>HR Manager Role Permissions:</h4>
      <ul>
        <li>✅ Create, edit, delete all opportunities</li>
        <li>✅ View all job applications</li>
        <li>✅ Manage user accounts</li>
        <li>✅ Access reporting features</li>
        <li>✅ Moderate content</li>
        <li>❌ System configuration changes</li>
      </ul>
      
      <h4>Administrator Role Permissions:</h4>
      <ul>
        <li>✅ Full system access</li>
        <li>✅ All content operations</li>
        <li>✅ User management</li>
        <li>✅ System configuration</li>
        <li>✅ Module installation</li>
        <li>✅ Security settings</li>
      </ul>
    </div>';
  }

  /**
   * Configuration section.
   */
  protected function getConfigurationContent() {
    return '
    <div class="section-description">
      Configure system settings, email notifications, and integrations.
    </div>
    
    <div class="checklist">
      <h4>⚙️ Configuration Areas:</h4>
      <ul class="section-steps">
        <li><div class="step-number">1</div><div class="step-content"><strong>Email Setup</strong><p>Configure SMTP and notification templates</p></div></li>
        <li><div class="step-number">2</div><div class="step-content"><strong>File Management</strong><p>Set up document upload and storage</p></div></li>
        <li><div class="step-number">3</div><div class="step-content"><strong>Views & Display</strong><p>Configure listing pages and dashboards</p></div></li>
      </ul>
    </div>';
  }

  protected function getConfigurationActions() {
    return '<div class="section-actions">
      ' . Link::createFromRoute('Site Settings', 'system.site_information_settings', [], ['attributes' => ['class' => ['btn-primary']]])->toString() . '
      ' . Link::createFromRoute('File System', 'system.file_system_settings', [], ['attributes' => ['class' => ['btn-secondary']]])->toString() . '
    </div>';
  }

  protected function getConfigurationDetailedContent() {
    return '
    <h3>System Configuration</h3>
    
    <div class="config-setup">
      <h4>Email Configuration</h4>
      <p>Set up email notifications for applications and updates.</p>
      
      <h4>File Upload Settings</h4>
      <ul>
        <li>Maximum file size: 25MB</li>
        <li>Allowed extensions: pdf, doc, docx</li>
        <li>Storage: Private file system recommended</li>
      </ul>
    </div>';
  }

  /**
   * Generate table of contents.
   */
  protected function getTableOfContents() {
    return '<div class="guide-toc">
      <h2>📑 Table of Contents</h2>
      <div class="quick-links-section">
        <div class="quick-links-grid">
          <a href="#overview" class="quick-link-card">
            <div class="quick-link-icon">🎯</div>
            <div class="quick-link-content">
              <h4>1. System Overview</h4>
              <p>Architecture, features & user roles</p>
            </div>
          </a>
          <a href="#candidate-guide" class="quick-link-card">
            <div class="quick-link-icon">👤</div>
            <div class="quick-link-content">
              <h4>2. Candidate Guide</h4>
              <p>Dashboard, applications & tracking</p>
            </div>
          </a>
          <a href="#admin-dashboard" class="quick-link-card">
            <div class="quick-link-icon">📊</div>
            <div class="quick-link-content">
              <h4>3. Admin Dashboard</h4>
              <p>Statistics & quick access</p>
            </div>
          </a>
          <a href="#post-config" class="quick-link-card">
            <div class="quick-link-icon">📝</div>
            <div class="quick-link-content">
              <h4>4. Post Configuration</h4>
              <p>Create & manage opportunity posts</p>
            </div>
          </a>
          <a href="#submissions-review" class="quick-link-card">
            <div class="quick-link-icon">📋</div>
            <div class="quick-link-content">
              <h4>5. Submissions Review</h4>
              <p>PDF & General applications</p>
            </div>
          </a>
          <a href="#reference-system" class="quick-link-card">
            <div class="quick-link-icon">✉️</div>
            <div class="quick-link-content">
              <h4>6. Reference Verification</h4>
              <p>Automated email verification</p>
            </div>
          </a>
          <a href="#lifecycle-management" class="quick-link-card">
            <div class="quick-link-icon">🔄</div>
            <div class="quick-link-content">
              <h4>7. Lifecycle Management</h4>
              <p>Status tracking & offers</p>
            </div>
          </a>
          <a href="#review-cycles" class="quick-link-card">
            <div class="quick-link-icon">📅</div>
            <div class="quick-link-content">
              <h4>8. Review Cycles</h4>
              <p>Batch & quarterly periods</p>
            </div>
          </a>
          <a href="#offer-letters" class="quick-link-card">
            <div class="quick-link-icon">📨</div>
            <div class="quick-link-content">
              <h4>9. Offer Letter System</h4>
              <p>Send, track & confirm offers</p>
            </div>
          </a>
          <a href="#user-roles" class="quick-link-card">
            <div class="quick-link-icon">🔐</div>
            <div class="quick-link-content">
              <h4>10. User Roles & Permissions</h4>
              <p>Access control configuration</p>
            </div>
          </a>
          <a href="#database-schema" class="quick-link-card">
            <div class="quick-link-icon">🗄️</div>
            <div class="quick-link-content">
              <h4>11. Database Schema</h4>
              <p>12 custom tables reference</p>
            </div>
          </a>
          <a href="#developer-docs" class="quick-link-card">
            <div class="quick-link-icon">💻</div>
            <div class="quick-link-content">
              <h4>12. Developer Documentation</h4>
              <p>Services, APIs & routes</p>
            </div>
          </a>
        </div>
      </div>
    </div>';
  }

  /**
   * Generate the main guide content.
   */
  protected function getGuideContent() {
    return '<div class="guide-content">
      
      <section id="overview" class="guide-section">
        <h2>🎯 1. System Overview</h2>
        <p>The IIST Opportunity Management System handles Post-Doctoral Fellowship (PDF) and General opportunity applications with complete lifecycle management from submission to joining.</p>
        
        <div class="feature-grid">
          <div class="feature-card">
            <h4>📄 PDF Applications</h4>
            <p>Post-Doctoral Fellowship positions with department & faculty mentor selection.</p>
            <ul>
              <li>Department-specific posts</li>
              <li>Faculty mentor assignment</li>
              <li>Reference verification required</li>
              <li>Batch-based review cycles</li>
            </ul>
          </div>
          
          <div class="feature-card">
            <h4>📋 General Applications</h4>
            <p>Standard opportunity positions for various roles at IIST.</p>
            <ul>
              <li>Category-based classification</li>
              <li>Flexible review periods</li>
              <li>Quarterly review cycles</li>
              <li>Simplified workflow</li>
            </ul>
          </div>
          
          <div class="feature-card">
            <h4>🔄 Lifecycle Management</h4>
            <p>Complete tracking from application to completion.</p>
            <ul>
              <li>Application status tracking</li>
              <li>Offer letter management</li>
              <li>Joining & completion dates</li>
              <li>Full audit history</li>
            </ul>
          </div>
        </div>

        <h3>👥 User Roles</h3>
        <div class="info-box">
          <h5>Three main user types access the system:</h5>
          <ul>
            <li><span class="role-badge role-candidate">Candidate</span> - Apply for opportunities, track applications, respond to offers</li>
            <li><span class="role-badge role-admin">Opportunity Admin</span> - Manage posts, review applications, send offers</li>
            <li><span class="role-badge role-faculty">Faculty</span> - Listed as mentors for PDF applications</li>
          </ul>
        </div>

        <h3>✅ Key Features</h3>
        <ul>
          <li>✅ Two application types: PDF & General</li>
          <li>✅ Automated reference verification via email</li>
          <li>✅ Batch & quarterly review cycles</li>
          <li>✅ Offer letter generation & tracking</li>
          <li>✅ Complete lifecycle management</li>
          <li>✅ Bulk status updates</li>
          <li>✅ CSV export functionality</li>
          <li>✅ 12 custom database tables</li>
        </ul>

        <h3>📊 Complete Application Journey</h3>
        <div class="workflow-container">
          <div class="workflow-steps" style="flex-wrap: wrap; justify-content: center;">
            <div class="workflow-step">1. Candidate Applies</div>
            <span class="workflow-arrow">→</span>
            <div class="workflow-step">2. References Verified</div>
            <span class="workflow-arrow">→</span>
            <div class="workflow-step">3. Admin Reviews</div>
            <span class="workflow-arrow">→</span>
            <div class="workflow-step success">4. Accept/Reject</div>
          </div>
          <div class="workflow-steps" style="flex-wrap: wrap; justify-content: center; margin-top: 10px;">
            <div class="workflow-step success">5. Send Offer</div>
            <span class="workflow-arrow">→</span>
            <div class="workflow-step">6. Candidate Responds</div>
            <span class="workflow-arrow">→</span>
            <div class="workflow-step">7. Joins</div>
            <span class="workflow-arrow">→</span>
            <div class="workflow-step success">8. Completed/Discontinued</div>
          </div>
        </div>
        <div class="info-box">
          <p><strong>Status Flow:</strong> Submitted → Accepted → Offer Sent → Offer Accepted → Joined → Completed (or Discontinued)</p>
        </div>
      </section>

      <section id="candidate-guide" class="guide-section">
        <h2>👤 2. Candidate Guide</h2>
        <p><strong>Access:</strong> <code>/candidate/dashboard</code></p>
        
        <div class="info-box success">
          <h5>🎯 For Job Seekers</h5>
          <p>This section explains how candidates can use the system to apply for opportunities and track their applications.</p>
        </div>

        <h3>2.1 Candidate Dashboard</h3>
        <p>After logging in, candidates see their personalized dashboard with:</p>
        <ul>
          <li><strong>Profile Card:</strong> Display picture, name, email, account created date</li>
          <li><strong>My Applications:</strong> Last 5 submissions with status and quick links</li>
          <li><strong>Available Opportunities:</strong> Open webforms/posts to apply</li>
        </ul>

        <h3>2.2 Applying for Opportunities</h3>
        <ol>
          <li>Click on an available opportunity card</li>
          <li>View positions/posts for that opportunity</li>
          <li>Select batch/period if applicable</li>
          <li>Fill the webform with required details</li>
          <li>Upload documents (CV, certificates)</li>
          <li>Provide reference details (if required)</li>
          <li>Submit the application</li>
        </ol>

        <h3>2.3 Tracking Applications</h3>
        <div class="status-grid">
          <div class="status-item"><span class="status-badge-large status-submitted">Submitted</span><p>Application received</p></div>
          <div class="status-item"><span class="status-badge-large status-accepted">Accepted</span><p>Selected for offer</p></div>
          <div class="status-item"><span class="status-badge-large status-rejected">Rejected</span><p>Not selected</p></div>
        </div>

        <h3>2.4 Responding to Offers</h3>
        <p>When selected, candidates receive an email with offer link:</p>
        <ul>
          <li><strong>Accept:</strong> Confirm to proceed with joining</li>
          <li><strong>Reject:</strong> Decline with optional reason</li>
        </ul>
        <div class="info-box warning">
          <h5>⚠️ Important</h5>
          <p>Offer links expire after a set period. Respond promptly to avoid missing the deadline.</p>
        </div>
      </section>

      <section id="admin-dashboard" class="guide-section">
        <h2>📊 3. Admin Dashboard</h2>
        <p><strong>Access:</strong> <code>/opportunity-admin/dashboard</code></p>
        <p><strong>Permission:</strong> <code>access opportunity admin dashboard</code></p>
        
        <h3>3.1 Dashboard Overview</h3>
        <p>The admin dashboard provides quick access to all management features:</p>
        
        <div class="feature-grid">
          <div class="feature-card">
            <h4>📈 Statistics</h4>
            <ul>
              <li>Total Applications count</li>
              <li>Active Candidates count</li>
            </ul>
          </div>
          <div class="feature-card">
            <h4>📄 PDF Management</h4>
            <ul>
              <li>Review PDF Submissions</li>
              <li>Create/Manage PDF Posts</li>
            </ul>
          </div>
          <div class="feature-card">
            <h4>📋 General Management</h4>
            <ul>
              <li>Review General Submissions</li>
              <li>Create/Manage General Posts</li>
            </ul>
          </div>
          <div class="feature-card">
            <h4>🗄️ Database (Admin Only)</h4>
            <ul>
              <li>View raw database tables</li>
              <li>Delete/truncate records</li>
            </ul>
          </div>
          <div class="feature-card">
            <h4>📨 Offer Management</h4>
            <ul>
              <li>Manage offer letters</li>
              <li>Track candidate responses</li>
            </ul>
          </div>
          <div class="feature-card">
            <h4>📧 Email Templates</h4>
            <ul>
              <li>Configure email templates</li>
              <li>Customize notifications</li>
            </ul>
          </div>
        </div>

        <h3>3.2 Quick Actions</h3>
        <div class="govt-section-actions">
          <a href="/opportunity-admin/submissions/pdf" class="govt-btn govt-btn-primary">📄 PDF Submissions</a>
          <a href="/opportunity-admin/submissions/general" class="govt-btn govt-btn-primary">📋 General Submissions</a>
          <a href="/admin/content/opportunity/post-config" class="govt-btn govt-btn-secondary">⚙️ Post Configuration</a>
          <a href="/admin/content/opportunity/lifecycle" class="govt-btn govt-btn-success">🔄 Lifecycle Management</a>
          <a href="/admin/content/opportunity/review-cycles" class="govt-btn govt-btn-warning">📅 Review Cycles</a>
          <a href="/opportunity-admin/offer-management" class="govt-btn govt-btn-success">📨 Offer Management</a>
          <a href="/opportunity-admin/email-templates" class="govt-btn govt-btn-secondary">📧 Email Templates</a>
          <a href="/admin/content/opportunity/database" class="govt-btn govt-btn-secondary">🗄️ Database</a>
        </div>
      </section>

      <section id="post-config" class="guide-section">
        <h2>📝 4. Post Configuration</h2>
        <p><strong>Access:</strong> <code>/admin/content/opportunity/post-config</code></p>
        
        <h3>4.1 Understanding Post Types</h3>
        <table class="guide-table">
          <tr><th>Type</th><th>Description</th><th>Features</th></tr>
          <tr><td><strong>PDF</strong></td><td>Post-Doctoral Fellowship</td><td>Department selection, Faculty mentor, Reference verification</td></tr>
          <tr><td><strong>Normal/General</strong></td><td>General opportunities</td><td>Category-based, Simpler workflow</td></tr>
        </table>

        <h3>4.2 Post Modes</h3>
        <table class="guide-table">
          <tr><th>Mode</th><th>Description</th><th>Use Case</th></tr>
          <tr><td><strong>Batch</strong></td><td>Fixed batch periods (e.g., Jan-Mar 2025)</td><td>Semester-based intake</td></tr>
          <tr><td><strong>Period/Continuous</strong></td><td>Quarterly review cycles</td><td>Rolling applications</td></tr>
        </table>

        <h3>4.3 Creating a New Post</h3>
        <ol>
          <li>Go to Post Configuration page</li>
          <li>Click "Add Post" button</li>
          <li>Fill required fields:
            <ul>
              <li><strong>Post Code:</strong> Unique identifier (e.g., PDF-2025-01)</li>
              <li><strong>Post Title:</strong> Display name</li>
              <li><strong>Post Type:</strong> PDF or Normal</li>
              <li><strong>Post Mode:</strong> Batch or Period</li>
              <li><strong>Batch Name:</strong> If batch mode (e.g., "January 2025")</li>
              <li><strong>Start/End Date:</strong> Application window</li>
              <li><strong>Category:</strong> Taxonomy term</li>
              <li><strong>Webform:</strong> Associated application form</li>
            </ul>
          </li>
          <li>Configure department/faculty filters (for PDF type)</li>
          <li>Save the post configuration</li>
        </ol>

        <h3>4.4 Post Status Indicators</h3>
        <div class="status-grid">
          <div class="status-item"><span class="status-badge-large status-accepted">Active</span><p>Currently accepting applications</p></div>
          <div class="status-item"><span class="status-badge-large status-offer_sent">Upcoming</span><p>Scheduled for future</p></div>
          <div class="status-item"><span class="status-badge-large status-rejected">Closed</span><p>Application period ended</p></div>
          <div class="status-item"><span class="status-badge-large status-discontinued">Inactive</span><p>Manually disabled</p></div>
        </div>
        
        <h3>4.5 Applications Report</h3>
        <p>From the post list, click "View Applications" to see:</p>
        <ul>
          <li>All applications for that post</li>
          <li>Candidate details and status</li>
          <li>Export to CSV option</li>
        </ul>
      </section>

      <section id="submissions-review" class="guide-section">
        <h2>📋 5. Submissions Review</h2>
        
        <h3>5.1 PDF Submissions</h3>
        <p><strong>Access:</strong> <code>/opportunity-admin/submissions/pdf</code></p>
        <p>Review Post-Doctoral Fellowship applications with department and faculty details.</p>

        <h3>5.2 General Submissions</h3>
        <p><strong>Access:</strong> <code>/opportunity-admin/submissions/general</code></p>
        <p>Review general opportunity applications.</p>

        <h3>5.3 Filter Options</h3>
        <ul>
          <li><strong>Post:</strong> Filter by specific post configuration</li>
          <li><strong>Batch/Period:</strong> Filter by batch name or review cycle</li>
          <li><strong>Application Status:</strong> Submitted, Accepted, Rejected</li>
          <li><strong>Lifecycle Status:</strong> Not Applicable, Offer Sent, Joined, Completed, Discontinued</li>
          <li><strong>Date Range:</strong> Filter by submission date</li>
          <li><strong>Search:</strong> Search by name or email</li>
        </ul>

        <h3>5.4 Bulk Actions</h3>
        <ol>
          <li>Select multiple applications using checkboxes</li>
          <li>Choose action: Accept or Reject</li>
          <li>Click "Apply to Selected"</li>
          <li>Confirm the bulk update</li>
        </ol>
        <div class="info-box warning">
          <h5>⚠️ Note on Reapply</h5>
          <p>When rejecting, the <code>can_reapply</code> flag controls if candidates can apply again. Set appropriately.</p>
        </div>

        <h3>5.5 Viewing Submission Details</h3>
        <p>Click on application ID to view:</p>
        <ul>
          <li>Complete submission data</li>
          <li>Reference approval status</li>
          <li>Status change history</li>
          <li>Admin notes</li>
        </ul>

        <h3>5.6 Admin Actions on Individual Submissions</h3>
        <table class="guide-table">
          <tr><th>Action</th><th>Description</th></tr>
          <tr><td><strong>Start Tracking</strong></td><td>Begin lifecycle tracking for an accepted application</td></tr>
          <tr><td><strong>Save Notes</strong></td><td>Add internal admin notes to the application</td></tr>
          <tr><td><strong>Change Status</strong></td><td>Update application status (Accept/Reject)</td></tr>
          <tr><td><strong>View History</strong></td><td>See all status changes with timestamps</td></tr>
        </table>

        <h3>5.7 CSV Export</h3>
        <p><strong>Export Route:</strong> <code>/admin/content/opportunity/applications/{post_id}/export</code></p>
        <p>Export filtered results to CSV for reporting and analysis. The export includes:</p>
        <ul>
          <li>Candidate details (name, email)</li>
          <li>Application status</li>
          <li>Lifecycle status</li>
          <li>Applied date</li>
          <li>Reference verification status</li>
        </ul>
      </section>

      <section id="reference-system" class="guide-section">
        <h2>✉️ 6. Reference Verification System</h2>
        <p>Automated email-based verification for candidate references.</p>
        
        <h3>6.1 How It Works</h3>
        <div class="workflow-container">
          <div class="workflow-steps">
            <div class="workflow-step">Candidate submits application with references</div>
            <span class="workflow-arrow">→</span>
            <div class="workflow-step">Admin creates reference records</div>
            <span class="workflow-arrow">→</span>
            <div class="workflow-step">System sends email with unique token</div>
            <span class="workflow-arrow">→</span>
            <div class="workflow-step">Reference clicks link & submits feedback</div>
            <span class="workflow-arrow">→</span>
            <div class="workflow-step success">Admin views aggregated status</div>
          </div>
        </div>

        <h3>6.2 Admin Actions</h3>
        <ul>
          <li><strong>Create Records:</strong> Auto-extract reference details from submission</li>
          <li><strong>Send Email:</strong> Send verification request to individual reference</li>
          <li><strong>Send All:</strong> Send to all pending references for a submission</li>
          <li><strong>Regenerate Token:</strong> Create new token for expired links</li>
        </ul>

        <h3>6.3 Reference Feedback Form (Public)</h3>
        <p><strong>URL:</strong> <code>/opportunity/reference-feedback/{token}</code></p>
        <p>References receive this link via email and can:</p>
        <ul>
          <li>Approve or Reject the candidate</li>
          <li>Provide comments</li>
          <li>Upload recommendation file (optional)</li>
        </ul>

        <h3>6.4 Reference Status Badge</h3>
        <p>In submission details, you will see summary like:</p>
        <div class="info-box">
          <p><strong>References:</strong> ✅ 2 Approved | ⏳ 1 Pending | ❌ 0 Rejected</p>
        </div>
      </section>

      <section id="lifecycle-management" class="guide-section">
        <h2>🔄 7. Lifecycle Management</h2>
        <p><strong>Access:</strong> <code>/admin/content/opportunity/lifecycle</code></p>
        
        <h3>7.1 Application Statuses</h3>
        <div class="status-grid">
          <div class="status-item"><span class="status-badge-large status-submitted">Submitted</span><p>Initial submission</p></div>
          <div class="status-item"><span class="status-badge-large status-accepted">Accepted</span><p>Application approved</p></div>
          <div class="status-item"><span class="status-badge-large status-rejected">Rejected</span><p>Not selected</p></div>
        </div>

        <h3>7.2 Lifecycle Statuses (After Acceptance)</h3>
        <div class="status-grid">
          <div class="status-item"><span class="status-badge-large" style="background:#f1f5f9;color:#64748b;">N/A</span><p>Not Applicable</p></div>
          <div class="status-item"><span class="status-badge-large status-offer_sent">Offer Sent</span><p>Offer letter sent</p></div>
          <div class="status-item"><span class="status-badge-large status-joined">Joined</span><p>Candidate joined</p></div>
          <div class="status-item"><span class="status-badge-large status-completed">Completed</span><p>Successfully completed</p></div>
          <div class="status-item"><span class="status-badge-large status-discontinued">Discontinued</span><p>Stopped before completion</p></div>
        </div>

        <h3>7.3 Lifecycle Overview Dashboard</h3>
        <p>Shows summary cards with counts:</p>
        <ul>
          <li>Total Approved applications</li>
          <li>Pending Offers</li>
          <li>Joined candidates</li>
          <li>Completed candidates</li>
        </ul>

        <h3>7.4 By Post View</h3>
        <p>Click on a post to see all approved candidates with lifecycle tracking:</p>
        <ul>
          <li>Filter by lifecycle status tabs</li>
          <li>Send offer letters</li>
          <li>Update lifecycle status with dates</li>
          <li>View complete status history</li>
        </ul>

        <h3>7.5 Status History</h3>
        <p>Complete audit trail showing:</p>
        <ul>
          <li>Old status → New status</li>
          <li>Changed by (user)</li>
          <li>Date/time of change</li>
          <li>Comments/notes</li>
        </ul>

        <h3>7.6 Transitioning Status</h3>
        <p>Admins can update lifecycle status at any stage:</p>
        <div class="workflow-container">
          <div class="workflow-steps" style="flex-wrap:wrap;justify-content:center;">
            <div class="workflow-step">Accepted</div>
            <span class="workflow-arrow">→</span>
            <div class="workflow-step">Offer Sent</div>
            <span class="workflow-arrow">→</span>
            <div class="workflow-step">Joined</div>
            <span class="workflow-arrow">→</span>
            <div class="workflow-step success">Completed</div>
          </div>
        </div>
        <p style="text-align:center;margin-top:10px;">↘ At any point can be moved to <span class="status-badge status-discontinued">Discontinued</span> with reason</p>
        
        <table class="guide-table">
          <tr><th>Transition</th><th>Required Data</th><th>Actions</th></tr>
          <tr><td>Accepted → Offer Sent</td><td>Offer letter file</td><td>System sends email with unique accept/reject link</td></tr>
          <tr><td>Offer Sent → Joined</td><td>Joining date</td><td>Can be set when candidate accepts or manually</td></tr>
          <tr><td>Joined → Completed</td><td>Completion date, Certificate (optional)</td><td>Mark successful completion</td></tr>
          <tr><td>Any → Discontinued</td><td>Discontinuation reason, Date</td><td>Mark premature exit at any stage</td></tr>
        </table>
      </section>

      <section id="review-cycles" class="guide-section">
        <h2>📅 8. Review Cycles</h2>
        <p><strong>Access:</strong> <code>/admin/content/opportunity/review-cycles</code></p>
        
        <h3>8.1 Cycle Types</h3>
        <table class="guide-table">
          <tr><th>Type</th><th>Description</th><th>Example</th></tr>
          <tr><td><strong>Batch</strong></td><td>Fixed named batches</td><td>January 2025, March 2025</td></tr>
          <tr><td><strong>Quarterly</strong></td><td>Q1-Q4 per year</td><td>Q1 2025, Q2 2025</td></tr>
        </table>

        <h3>8.2 Generate Quarterly Cycles</h3>
        <p>Auto-generate all 4 quarters for a year:</p>
        <ol>
          <li>Select the post configuration</li>
          <li>Click "Generate Quarterly Cycles"</li>
          <li>Enter the year</li>
          <li>System creates Q1, Q2, Q3, Q4 cycles</li>
        </ol>

        <h3>8.3 Cycle Fields</h3>
        <ul>
          <li><strong>Cycle Name:</strong> Display name (e.g., "Q1 2025")</li>
          <li><strong>Start Date:</strong> Applications open</li>
          <li><strong>End Date:</strong> Applications close</li>
          <li><strong>Review Start:</strong> When review begins</li>
          <li><strong>Selection Limit:</strong> Max selections per cycle</li>
          <li><strong>Status:</strong> Active/Inactive</li>
        </ul>
      </section>

      <section id="offer-letters" class="guide-section">
        <h2>📨 9. Offer Letter System</h2>
        
        <h3>9.1 Sending Offers</h3>
        <p>For accepted PDF applications:</p>
        <ol>
          <li>Go to Lifecycle Management</li>
          <li>Find the accepted application</li>
          <li>Click "Send Offer" button</li>
          <li>System generates unique token</li>
          <li>Email sent to candidate with accept/reject link</li>
        </ol>

        <h3>9.2 Offer Statuses</h3>
        <table class="guide-table">
          <tr><th>Status</th><th>Description</th></tr>
          <tr><td><strong>Pending</strong></td><td>Offer created, not yet sent</td></tr>
          <tr><td><strong>Sent</strong></td><td>Email sent, awaiting response</td></tr>
          <tr><td><strong>Accepted</strong></td><td>Candidate accepted</td></tr>
          <tr><td><strong>Rejected</strong></td><td>Candidate declined</td></tr>
          <tr><td><strong>Expired</strong></td><td>No response within deadline</td></tr>
          <tr><td><strong>Cancelled</strong></td><td>Admin cancelled the offer</td></tr>
        </table>

        <h3>9.3 Candidate Response</h3>
        <p>Candidates receive email with link: <code>/opportunity/offer/{token}/accept</code> or <code>/reject</code></p>
        <ul>
          <li><strong>Accept:</strong> Shows confirmation page, updates lifecycle to "Joined" flow</li>
          <li><strong>Reject:</strong> Shows form for optional rejection reason</li>
        </ul>

        <h3>9.4 Document Types</h3>
        <ul>
          <li><strong>offer_letter:</strong> Initial offer</li>
          <li><strong>appointment_letter:</strong> After acceptance</li>
          <li><strong>certificate:</strong> Completion certificate</li>
          <li><strong>extension_letter:</strong> For extensions</li>
        </ul>
      </section>

      <section id="user-roles" class="guide-section">
        <h2>🔐 10. User Roles & Permissions</h2>
        
        <h3>10.1 Defined Roles</h3>
        <table class="guide-table">
          <tr><th>Role</th><th>Machine Name</th><th>Purpose</th></tr>
          <tr><td><span class="role-badge role-candidate">Candidate</span></td><td>candidate</td><td>Apply & track applications</td></tr>
          <tr><td><span class="role-badge role-admin">Opportunity Admin</span></td><td>opportunity_admin</td><td>Manage all aspects</td></tr>
          <tr><td><span class="role-badge role-faculty">Faculty</span></td><td>faculty</td><td>Listed as mentors</td></tr>
        </table>

        <h3>10.2 Key Permissions</h3>
        <table class="guide-table">
          <tr><th>Permission</th><th>Role</th><th>Description</th></tr>
          <tr><td><code>access candidate dashboard</code></td><td>Candidate</td><td>Access candidate portal</td></tr>
          <tr><td><code>access opportunity admin dashboard</code></td><td>Opportunity Admin</td><td>Full admin access</td></tr>
          <tr><td><code>view own opportunity applications</code></td><td>Candidate</td><td>View own submissions</td></tr>
          <tr><td><code>access opportunity content</code></td><td>All</td><td>View opportunity listings</td></tr>
        </table>

        <h3>10.3 Admin Capabilities</h3>
        <ul>
          <li>✅ Create/edit/delete post configurations</li>
          <li>✅ Review all submissions</li>
          <li>✅ Accept/reject applications</li>
          <li>✅ Send reference verification emails</li>
          <li>✅ Manage lifecycle status</li>
          <li>✅ Send offer letters</li>
          <li>✅ Generate review cycles</li>
          <li>✅ Export data to CSV</li>
          <li>✅ Access database management</li>
        </ul>
      </section>

      <section id="database-schema" class="guide-section">
        <h2>🗄️ 11. Database Schema</h2>
        <p>The system uses 12 custom database tables:</p>
        
        <h3>11.1 Core Tables</h3>
        <div class="db-table-card">
          <div class="db-table-header">
            <span class="db-table-name">avt_post_applying_config</span>
            <span class="db-table-badge">Post Configuration</span>
          </div>
          <div class="db-table-content">
            <p>Stores opportunity post configurations</p>
            <p><strong>Key fields:</strong> id, post_code, post_title, post_type, post_mode, batch_name, start_date, end_date, category_tid, webform_id, status</p>
          </div>
        </div>

        <div class="db-table-card">
          <div class="db-table-header">
            <span class="db-table-name">avt_post_candidate_applications</span>
            <span class="db-table-badge">Applications</span>
          </div>
          <div class="db-table-content">
            <p>Tracks all candidate applications</p>
            <p><strong>Key fields:</strong> id, candidate_uid, post_config_id, submission_id, application_status, lifecycle_status, can_reapply, batch_name, applied_at</p>
          </div>
        </div>

        <div class="db-table-card">
          <div class="db-table-header">
            <span class="db-table-name">avt_post_review_cycles</span>
            <span class="db-table-badge">Review Cycles</span>
          </div>
          <div class="db-table-content">
            <p>Manages batch and quarterly review cycles</p>
            <p><strong>Key fields:</strong> id, post_config_id, cycle_name, cycle_type, start_date, end_date, review_start_date, selection_limit, status</p>
          </div>
        </div>

        <h3>11.2 Reference Tables</h3>
        <div class="db-table-card">
          <div class="db-table-header">
            <span class="db-table-name">avt_opportunity_reference_approvals</span>
            <span class="db-table-badge">Reference Approvals</span>
          </div>
          <div class="db-table-content">
            <p>Tracks reference verification status</p>
            <p><strong>Key fields:</strong> id, submission_id, approver_name, approver_email, approval_token, status, comments, file_id, token_expires_at</p>
          </div>
        </div>

        <h3>11.3 Tracking Tables</h3>
        <div class="db-table-card">
          <div class="db-table-header">
            <span class="db-table-name">avt_opportunity_status_history</span>
            <span class="db-table-badge">Audit Log</span>
          </div>
          <div class="db-table-content">
            <p>Complete status change audit trail</p>
            <p><strong>Key fields:</strong> id, application_id, status_type, old_status, new_status, changed_by_uid, comments, changed_at</p>
          </div>
        </div>

        <div class="db-table-card">
          <div class="db-table-header">
            <span class="db-table-name">avt_opportunity_offer_tracking</span>
            <span class="db-table-badge">Offer Tracking</span>
          </div>
          <div class="db-table-content">
            <p>Tracks offer letter status</p>
            <p><strong>Key fields:</strong> id, application_id, offer_token, status, expires_at, sent_at, responded_at</p>
          </div>
        </div>

        <h3>11.4 All Tables List</h3>
        <ol>
          <li><code>avt_post_applying_config</code> - Post configurations</li>
          <li><code>avt_post_candidate_applications</code> - Applications</li>
          <li><code>avt_post_department_faculty</code> - Department-faculty mapping</li>
          <li><code>avt_post_review_cycles</code> - Review cycles</li>
          <li><code>avt_opportunity_reference_approvals</code> - Reference approvals</li>
          <li><code>avt_reference_verification_tokens</code> - Verification tokens</li>
          <li><code>avt_reference_feedback</code> - Reference feedback</li>
          <li><code>avt_reference_queue</code> - Email queue</li>
          <li><code>avt_webform_reference_config</code> - Webform settings</li>
          <li><code>avt_opportunity_status_history</code> - Status audit log</li>
          <li><code>avt_opportunity_offer_tracking</code> - Offer tracking</li>
          <li><code>avt_opportunity_documents</code> - Generated documents</li>
        </ol>

        <h3>11.5 Database Management Interface</h3>
        <p><strong>Access:</strong> <code>/admin/content/opportunity/database</code></p>
        <p><strong>Permission:</strong> Administrator only</p>
        <div class="info-box warning">
          <h5>⚠️ Caution: Administrator Feature</h5>
          <p>The database management interface allows direct table manipulation. Use with extreme care.</p>
        </div>
        <p><strong>Available Operations:</strong></p>
        <ul>
          <li><strong>View Tables:</strong> Browse all 12 custom tables</li>
          <li><strong>View Records:</strong> See raw table data with pagination</li>
          <li><strong>Delete Records:</strong> Remove individual records</li>
          <li><strong>Truncate Tables:</strong> Clear all data from a table (requires confirmation)</li>
        </ul>
      </section>

      <section id="developer-docs" class="guide-section">
        <h2>💻 12. Developer Documentation</h2>
        
        <h3>12.1 Services</h3>
        <table class="guide-table">
          <tr><th>Service</th><th>Purpose</th></tr>
          <tr><td><code>LifecycleManagementService</code></td><td>Status updates, history, statistics</td></tr>
          <tr><td><code>ReferenceApprovalService</code></td><td>Reference emails, tokens, feedback</td></tr>
          <tr><td><code>ReviewCycleService</code></td><td>Cycle management, quarterly generation</td></tr>
          <tr><td><code>OfferLetterService</code></td><td>Offer creation, acceptance, rejection</td></tr>
          <tr><td><code>PostApplyingConfigService</code></td><td>Post config CRUD, application recording</td></tr>
          <tr><td><code>SubmissionDetailsService</code></td><td>Extract submission data, formatting</td></tr>
        </table>

        <h3>12.2 Key Routes</h3>
        <table class="guide-table">
          <tr><th>Path</th><th>Controller</th><th>Purpose</th></tr>
          <tr><td>/candidate/dashboard</td><td>CandidateDashboard</td><td>Candidate home</td></tr>
          <tr><td>/opportunity-admin/dashboard</td><td>OpportunityAdminDashboard</td><td>Admin home</td></tr>
          <tr><td>/opportunity-admin/submissions/{type}</td><td>SubmissionsReview</td><td>Review apps</td></tr>
          <tr><td>/admin/content/opportunity/lifecycle</td><td>LifecycleManagement</td><td>Lifecycle mgmt</td></tr>
          <tr><td>/admin/content/opportunity/post-config</td><td>PostApplyingAdmin</td><td>Post config</td></tr>
          <tr><td>/opportunity/reference-feedback/{token}</td><td>ReferenceApproval</td><td>Public feedback</td></tr>
          <tr><td>/opportunity/offer/{token}/{action}</td><td>OfferResponse</td><td>Accept/reject</td></tr>
          <tr><td>/opportunity-admin/offer-management</td><td>OfferManagement</td><td>Offer dashboard</td></tr>
          <tr><td>/opportunity-admin/email-templates</td><td>EmailTemplateSettings</td><td>Email templates</td></tr>
          <tr><td>/opportunity-admin/settings-overview</td><td>OpportunityAdminDashboard</td><td>Settings overview</td></tr>
        </table>

        <h3>12.3 AJAX Endpoints</h3>
        <ul>
          <li><code>/avt-opportunity/ajax/departments</code> - Get departments dropdown</li>
          <li><code>/avt-opportunity/ajax/faculty</code> - Get faculty by department</li>
        </ul>

        <h3>12.4 Module Structure</h3>
        <pre style="background:#f8fafc;padding:15px;border-radius:8px;overflow-x:auto;">
avt_opportunity/
├── src/
│   ├── Controller/
│   │   ├── CandidateDashboardController.php
│   │   ├── OpportunityAdminDashboardController.php
│   │   ├── SubmissionsReviewController.php
│   │   ├── LifecycleManagementController.php
│   │   ├── PostApplyingAdminController.php
│   │   ├── ReferenceApprovalController.php
│   │   ├── ReviewCycleAdminController.php
│   │   ├── OfferResponseController.php
│   │   ├── OfferManagementController.php
│   │   ├── DatabaseManagementController.php
│   │   └── WebformAjaxController.php
│   ├── Service/
│   │   ├── LifecycleManagementService.php
│   │   ├── ReferenceApprovalService.php
│   │   ├── ReviewCycleService.php
│   │   ├── OfferLetterService.php
│   │   └── PostApplyingConfigService.php
│   ├── Form/
│   │   ├── PostApplyingConfigForm.php
│   │   ├── ReviewCycleForm.php
│   │   ├── SendOfferForm.php
│   │   ├── LifecycleStatusUpdateForm.php
│   │   └── EmailTemplateSettingsForm.php
│   └── Plugin/
├── avt_opportunity.install (database schema)
├── avt_opportunity.routing.yml
├── avt_opportunity.services.yml
└── avt_opportunity.permissions.yml
        </pre>
      </section>

      <section id="quick-links-final" class="guide-section">
        <h2>🚀 Quick Access Links</h2>
        <div class="govt-section-actions">
          <a href="/candidate/dashboard" class="govt-btn govt-btn-primary">👤 Candidate Dashboard</a>
          <a href="/opportunity-admin/dashboard" class="govt-btn govt-btn-primary">📊 Admin Dashboard</a>
          <a href="/opportunity-admin/submissions/pdf" class="govt-btn govt-btn-secondary">📄 PDF Submissions</a>
          <a href="/opportunity-admin/submissions/general" class="govt-btn govt-btn-secondary">📋 General Submissions</a>
          <a href="/admin/content/opportunity/post-config" class="govt-btn govt-btn-secondary">⚙️ Post Configuration</a>
          <a href="/admin/content/opportunity/lifecycle" class="govt-btn govt-btn-success">🔄 Lifecycle Management</a>
          <a href="/admin/content/opportunity/review-cycles" class="govt-btn govt-btn-warning">📅 Review Cycles</a>
          <a href="/opportunity-admin/offer-management" class="govt-btn govt-btn-success">📨 Offer Management</a>
          <a href="/opportunity-admin/email-templates" class="govt-btn govt-btn-secondary">📧 Email Templates</a>
          <a href="/admin/content/opportunity/database" class="govt-btn govt-btn-secondary">🗄️ Database Management</a>
        </div>
      </section>

    </div>';
  }

}
