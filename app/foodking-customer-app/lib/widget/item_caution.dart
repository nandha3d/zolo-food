// ignore_for_file: must_be_immutable

import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:get/get.dart';
import '../util/constant.dart';

class ItemCaution extends StatefulWidget {
  String? itemName;
  String? itemCaution;
  ItemCaution({super.key, this.itemName, this.itemCaution});

  @override
  State<ItemCaution> createState() => _ItemCautionState();
}

class _ItemCautionState extends State<ItemCaution> {
  @override
  Widget build(BuildContext context) {
    return Container(
      height: 300.h,
      width: double.infinity,
      decoration: BoxDecoration(
        borderRadius: const BorderRadius.only(
            topLeft: Radius.circular(16), topRight: Radius.circular(16)),
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: AppColor.gray.withOpacity(0.5),
            offset: const Offset(
              0.0,
              6.0,
            ),
            blurRadius: 30.r,
            spreadRadius: 10.r,
          ),
        ],
      ),
      child: Padding(
        padding: EdgeInsets.all(16.r),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Flexible(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'NUTRITION, PREP & ALLERGENS',
                        style: TextStyle(
                          fontFamily: 'Rubik',
                          fontWeight: FontWeight.w700,
                          fontSize: 10.sp,
                          color: AppColor.primaryColor,
                          letterSpacing: 0.6,
                        ),
                      ),
                      SizedBox(height: 2.h),
                      Text(
                        widget.itemName!,
                        style: TextStyle(
                          fontFamily: 'Rubik',
                          fontWeight: FontWeight.w700,
                          fontSize: 14.sp,
                          color: AppColor.fontColor,
                        ),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
                const SizedBox(
                  width: 10,
                ),
                InkWell(
                  onTap: () {
                    Get.back();
                  },
                  child: SizedBox(
                    width: 20.w,
                    height: 20.h,
                    child: SvgPicture.asset(
                      Images.IconClose,
                      fit: BoxFit.cover,
                      colorFilter: ColorFilter.mode(
                          AppColor.primaryColor, BlendMode.srcIn),
                    ),
                  ),
                ),
              ],
            ),
            SizedBox(
              height: 14.h,
            ),
            Expanded(
              child: SingleChildScrollView(
                child: Container(
                  width: double.infinity,
                  padding: EdgeInsets.all(12.r),
                  decoration: BoxDecoration(
                    color: AppColor.lavenderSurface,
                    borderRadius: BorderRadius.circular(12.r),
                    border: Border.all(color: AppColor.lavenderBadge),
                  ),
                  child: Text(
                    widget.itemCaution!,
                    style: TextStyle(
                      fontFamily: 'Rubik',
                      fontWeight: FontWeight.w500,
                      fontSize: 12.5.sp,
                      height: 1.45,
                      color: AppColor.fontColor,
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
