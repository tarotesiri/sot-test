<?php
/**
 *  ============================================================================
 *    Project Name : SIAM Online Training
 *    File Name : CertificateModel.php
 *    Description : จัดการฐานข้อมูลสำหรับตารางใบเซอร์ (sot_certificates)
 * ============================================================================
 *    Author : TaRote SiRi
 *    Email : *******.***@*****.***
 *    Created Date : 2026-12-01
 *    Version : 1.0.0
 *    License : Proprietary (ใช้ภายในองค์กร ********* เท่านั้น)
 * ============================================================================
**/
declare(strict_types=1);

namespace Modules\Certificate\Models;

use App\Core\Model;

final class CertificateModel extends Model
{
    protected static string $table = 'certificates';
}