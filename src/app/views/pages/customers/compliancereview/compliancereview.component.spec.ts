import { ComponentFixture, TestBed } from '@angular/core/testing';

import { CompliancereviewComponent } from './compliancereview.component';

describe('CompliancereviewComponent', () => {
  let component: CompliancereviewComponent;
  let fixture: ComponentFixture<CompliancereviewComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ CompliancereviewComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(CompliancereviewComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
